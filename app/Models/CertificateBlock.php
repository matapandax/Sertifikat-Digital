<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateBlock extends Model
{
    protected $fillable = [
        'credential_id',
        'block_index',
        'event_type',
        'payload_hash',
        'previous_hash',
        'block_hash',
        'chain_network',
        'chain_id',
        'chain_status',
        'chain_tx_hash',
        'chain_explorer_url',
        'chain_payload',
        'chain_error',
        'anchored_at',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'anchored_at' => 'datetime',
        ];
    }

    public function credential(): BelongsTo
    {
        return $this->belongsTo(Credential::class);
    }
}
