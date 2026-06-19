<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Credential extends Model
{
    protected $fillable = [
        'certificate_group_id',
        'external_id',
        'recipient_name',
        'recipient_email',
        'status',
        'issue_date',
        'expiry_date',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'array',
            'issue_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CertificateGroup::class, 'certificate_group_id');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(CertificateBlock::class);
    }

    public function latestBlock(): HasOne
    {
        return $this->hasOne(CertificateBlock::class)->latestOfMany('block_index');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CredentialEvent::class)->latest('occurred_at');
    }

    public function verification(): HasOne
    {
        return $this->hasOne(CredentialVerification::class);
    }

    public function getRouteKeyName(): string
    {
        return 'external_id';
    }
}
