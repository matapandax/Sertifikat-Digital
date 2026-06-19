<?php

namespace App\Services;

use App\Models\Credential;
use App\Models\CredentialEvent;
use App\Models\CredentialVerification;
use Illuminate\Support\Str;

class CredentialLifecycle
{
    public function ensureVerification(Credential $credential): CredentialVerification
    {
        return CredentialVerification::query()->firstOrCreate(
            ['credential_id' => $credential->id],
            [
                'verification_key' => $this->newVerificationKey(),
                'status' => $this->verificationStatus($credential),
            ],
        );
    }

    public function recordEvent(Credential $credential, string $type, array $metadata = [], ?string $actor = 'system'): CredentialEvent
    {
        return CredentialEvent::query()->create([
            'credential_id' => $credential->id,
            'type' => $type,
            'actor' => $actor,
            'metadata' => $metadata ?: null,
            'occurred_at' => now(),
        ]);
    }

    public function syncVerificationStatus(Credential $credential): CredentialVerification
    {
        $verification = $this->ensureVerification($credential);
        $status = $this->verificationStatus($credential);

        $verification->forceFill([
            'status' => $status,
            'verified_at' => $status === 'valid' ? ($verification->verified_at ?? now()) : $verification->verified_at,
        ])->save();

        return $verification;
    }

    private function verificationStatus(Credential $credential): string
    {
        $statuses = collect($credential->status ?? [])->map(fn (string $status) => Str::lower($status));

        if ($statuses->contains('revoked')) {
            return 'revoked';
        }

        if ($credential->expiry_date && $credential->expiry_date->isPast()) {
            return 'expired';
        }

        if (! $statuses->contains('issued')) {
            return 'pending';
        }

        return 'valid';
    }

    private function newVerificationKey(): string
    {
        do {
            $key = (string) Str::uuid();
        } while (CredentialVerification::query()->where('verification_key', $key)->exists());

        return $key;
    }
}
