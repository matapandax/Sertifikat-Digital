<?php

namespace App\Services;

use App\Models\CertificateBlock;
use App\Models\Credential;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CertificateBlockchain
{
    private const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    public function issue(Credential $credential, string $eventType = 'issued'): CertificateBlock
    {
        $block = DB::transaction(function () use ($credential, $eventType): CertificateBlock {
            $credential->loadMissing('group');

            $payloadHash = $this->payloadHash($credential);
            $latestForCredential = $credential->blocks()->latest('block_index')->lockForUpdate()->first();

            if ($latestForCredential?->payload_hash === $payloadHash && $latestForCredential->event_type === $eventType) {
                return $latestForCredential;
            }

            $latestBlock = CertificateBlock::query()->latest('block_index')->lockForUpdate()->first();
            $blockIndex = ((int) ($latestBlock?->block_index ?? 0)) + 1;
            $previousHash = $latestBlock?->block_hash ?? self::GENESIS_HASH;
            $issuedAt = Carbon::createFromFormat('Y-m-d H:i:s', Carbon::now()->format('Y-m-d H:i:s'));
            $blockHash = $this->blockHash($blockIndex, $eventType, $payloadHash, $previousHash, $issuedAt);

            return CertificateBlock::query()->create([
                'credential_id' => $credential->id,
                'block_index' => $blockIndex,
                'event_type' => $eventType,
                'payload_hash' => $payloadHash,
                'previous_hash' => $previousHash,
                'block_hash' => $blockHash,
                'issued_at' => $issuedAt,
            ]);
        });

        if ($this->shouldAnchor($block)) {
            return $this->anchorOnChain($block);
        }

        return $block;
    }

    public function verify(CertificateBlock $block): array
    {
        $block->loadMissing('credential.group');

        $expectedPayloadHash = $this->payloadHash($block->credential);
        $expectedBlockHash = $this->blockHash(
            (int) $block->block_index,
            $block->event_type,
            $block->payload_hash,
            $block->previous_hash,
            $block->issued_at,
        );

        $previousBlock = CertificateBlock::query()
            ->where('block_index', $block->block_index - 1)
            ->first();

        $previousHashMatches = (int) $block->block_index === 1
            ? $block->previous_hash === self::GENESIS_HASH
            : $previousBlock?->block_hash === $block->previous_hash;

        $this->refreshOnChainStatus($block);

        return [
            'valid' => hash_equals($expectedPayloadHash, $block->payload_hash)
                && hash_equals($expectedBlockHash, $block->block_hash)
                && $previousHashMatches,
            'payload_hash_matches' => hash_equals($expectedPayloadHash, $block->payload_hash),
            'block_hash_matches' => hash_equals($expectedBlockHash, $block->block_hash),
            'previous_hash_matches' => $previousHashMatches,
            'on_chain' => in_array($block->chain_status, ['anchored', 'confirmed'], true),
            'on_chain_status' => $block->chain_status ?? 'pending',
            'on_chain_error' => $block->chain_error,
        ];
    }

    public function anchor(CertificateBlock $block): CertificateBlock
    {
        if (! $this->shouldAnchor($block)) {
            return $block;
        }

        return $this->anchorOnChain($block);
    }

    private function anchorOnChain(CertificateBlock $block): CertificateBlock
    {
        $block->loadMissing('credential');

        $payload = $this->chainPayload($block);

        $block->forceFill([
            'chain_network' => config('blockchain.network'),
            'chain_id' => (int) config('blockchain.chain_id'),
            'chain_status' => 'pending',
            'chain_payload' => $payload,
        ])->save();

        if (! config('blockchain.enabled')) {
            $block->forceFill([
                'chain_status' => 'pending_configuration',
                'chain_error' => 'Blockchain RPC is not configured. Set BLOCKCHAIN_ENABLED=true and configure the EVM RPC sender.',
            ])->save();

            return $block;
        }

        try {
            $transactionHash = $this->sendEvmTransaction($payload);

            $block->forceFill([
                'chain_status' => 'anchored',
                'chain_tx_hash' => $transactionHash,
                'chain_explorer_url' => rtrim((string) config('blockchain.explorer_url'), '/') . '/' . $transactionHash,
                'chain_error' => null,
                'anchored_at' => now(),
            ])->save();
        } catch (RuntimeException $exception) {
            Log::warning('Certificate blockchain anchoring failed.', [
                'certificate_block_id' => $block->id,
                'error' => $exception->getMessage(),
            ]);

            $block->forceFill([
                'chain_status' => 'failed',
                'chain_error' => $exception->getMessage(),
            ])->save();
        }

        return $block;
    }

    private function shouldAnchor(CertificateBlock $block): bool
    {
        return ! $block->chain_tx_hash
            && ! in_array($block->chain_status, ['anchored', 'confirmed'], true);
    }

    private function refreshOnChainStatus(CertificateBlock $block): void
    {
        if (! config('blockchain.enabled') || ! $block->chain_tx_hash || $block->chain_status === 'confirmed') {
            return;
        }

        try {
            $transaction = $this->rpc('eth_getTransactionByHash', [$block->chain_tx_hash]);
            $receipt = $this->rpc('eth_getTransactionReceipt', [$block->chain_tx_hash]);
        } catch (RuntimeException $exception) {
            return;
        }

        $expectedInput = $this->toHex($block->chain_payload ?? $this->chainPayload($block));
        $transactionInput = strtolower((string) ($transaction['input'] ?? ''));
        $chainPayloadMatches = $transactionInput === strtolower($expectedInput);
        $isMined = ! empty($receipt['blockNumber']);

        if ($chainPayloadMatches && $isMined) {
            $block->forceFill([
                'chain_status' => 'confirmed',
                'chain_error' => null,
            ])->save();
        }
    }

    private function sendEvmTransaction(string $payload): string
    {
        $from = config('blockchain.from_address');
        $to = config('blockchain.to_address') ?: $from;

        if (! config('blockchain.rpc_url') || ! $from || ! $to) {
            throw new RuntimeException('Missing BLOCKCHAIN_RPC_URL, BLOCKCHAIN_FROM_ADDRESS, or BLOCKCHAIN_TO_ADDRESS.');
        }

        $hash = $this->rpc('eth_sendTransaction', [[
            'from' => $from,
            'to' => $to,
            'value' => '0x0',
            'gas' => config('blockchain.gas'),
            'data' => $this->toHex($payload),
        ]]);

        if (! is_string($hash) || ! preg_match('/^0x[a-fA-F0-9]{64}$/', $hash)) {
            throw new RuntimeException('RPC did not return a valid transaction hash.');
        }

        return $hash;
    }

    private function rpc(string $method, array $params): mixed
    {
        $response = Http::timeout((int) config('blockchain.timeout'))
            ->acceptJson()
            ->post((string) config('blockchain.rpc_url'), [
                'jsonrpc' => '2.0',
                'id' => random_int(1, PHP_INT_MAX),
                'method' => $method,
                'params' => $params,
            ]);

        if (! $response->ok()) {
            throw new RuntimeException("RPC HTTP {$response->status()} while calling {$method}.");
        }

        $json = $response->json();

        if (isset($json['error'])) {
            $message = is_array($json['error']) ? ($json['error']['message'] ?? json_encode($json['error'])) : (string) $json['error'];
            throw new RuntimeException("RPC {$method} failed: {$message}");
        }

        return $json['result'] ?? null;
    }

    private function chainPayload(CertificateBlock $block): string
    {
        return json_encode([
            'type' => 'certificate-proof',
            'version' => 1,
            'credential_id' => $block->credential?->external_id,
            'event_type' => $block->event_type,
            'payload_hash' => '0x' . $block->payload_hash,
            'block_hash' => '0x' . $block->block_hash,
            'previous_hash' => '0x' . $block->previous_hash,
            'issued_at' => $block->issued_at?->toIso8601String(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function toHex(string $value): string
    {
        return '0x' . bin2hex($value);
    }

    private function payloadHash(Credential $credential): string
    {
        $payload = [
            'credential_id' => $credential->external_id,
            'recipient_name' => $credential->recipient_name,
            'recipient_email' => $credential->recipient_email,
            'group_identifier' => $credential->group?->identifier,
            'group_name' => $credential->group?->name,
            'status' => array_values($credential->status ?? []),
            'issue_date' => $credential->issue_date?->format('Y-m-d'),
            'expiry_date' => $credential->expiry_date?->format('Y-m-d'),
        ];

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function blockHash(int $blockIndex, string $eventType, string $payloadHash, string $previousHash, Carbon $issuedAt): string
    {
        return hash('sha256', implode('|', [
            $blockIndex,
            $eventType,
            $payloadHash,
            $previousHash,
            $issuedAt->format('Y-m-d H:i:s'),
        ]));
    }
}
