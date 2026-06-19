<?php

use App\Models\CertificateBlock;
use App\Services\CertificateBlockchain;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('certificates:anchor-blockchain {--limit=50}', function (CertificateBlockchain $blockchain): int {
    $blocks = CertificateBlock::query()
        ->with('credential')
        ->whereNull('chain_tx_hash')
        ->whereNotIn('chain_status', ['anchored', 'confirmed'])
        ->orderBy('block_index')
        ->limit((int) $this->option('limit'))
        ->get();

    if ($blocks->isEmpty()) {
        $this->info('No certificate blocks need blockchain anchoring.');

        return self::SUCCESS;
    }

    foreach ($blocks as $block) {
        $anchored = $blockchain->anchor($block);
        $label = $anchored->chain_tx_hash ?: $anchored->chain_status;

        $this->line("Block #{$anchored->block_index}: {$label}");
    }

    return self::SUCCESS;
})->purpose('Anchor pending certificate proofs to the configured blockchain network');
