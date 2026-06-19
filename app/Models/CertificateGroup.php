<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificateGroup extends Model
{
    protected $fillable = [
        'external_id',
        'identifier',
        'name',
        'credentials_count',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'last_synced_at' => 'date',
        ];
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(Credential::class);
    }
}
