<?php

namespace App\Services;

use App\Models\CreditTransaction;
use App\Models\Credential;
use RuntimeException;

class CreditLedger
{
    public function balance(): int
    {
        return CreditTransaction::balance();
    }

    public function topUp(int $quantity, string $description = 'Credit top up'): CreditTransaction
    {
        return CreditTransaction::query()->create([
            'type' => 'topup',
            'quantity' => $quantity,
            'description' => $description,
            'metadata' => ['source' => 'manual'],
        ]);
    }

    public function consumeForCredential(Credential $credential, string $description = 'Credential issued'): CreditTransaction
    {
        if ($this->hasCredentialUsage($credential)) {
            throw new RuntimeException('Credit already consumed for this credential.');
        }

        if ($this->balance() < 1) {
            throw new RuntimeException('Not enough credits. Top up credits before issuing new credentials.');
        }

        return CreditTransaction::query()->create([
            'type' => 'usage',
            'quantity' => -1,
            'description' => $description,
            'metadata' => [
                'credential_id' => $credential->external_id,
                'recipient_email' => $credential->recipient_email,
            ],
        ]);
    }

    public function hasCredentialUsage(Credential $credential): bool
    {
        return CreditTransaction::query()
            ->where('type', 'usage')
            ->where('metadata->credential_id', $credential->external_id)
            ->exists();
    }
}
