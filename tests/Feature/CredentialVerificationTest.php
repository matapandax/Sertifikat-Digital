<?php

use App\Models\CertificateGroup;
use App\Models\Credential;
use App\Services\CredentialLifecycle;

test('credential verification page uses a public verification key', function () {
    $group = CertificateGroup::query()->create([
        'external_id' => 'group-test',
        'identifier' => 'course-v1:ICE+TEST101',
        'name' => 'Test Course',
        'credentials_count' => 1,
        'last_synced_at' => now(),
    ]);

    $credential = Credential::query()->create([
        'certificate_group_id' => $group->id,
        'external_id' => 'CERT-001',
        'recipient_name' => 'Test Learner',
        'recipient_email' => 'learner@example.com',
        'status' => ['Issued'],
        'issue_date' => now()->toDateString(),
    ]);

    $lifecycle = app(CredentialLifecycle::class);
    $verification = $lifecycle->syncVerificationStatus($credential);
    $lifecycle->recordEvent($credential, 'issued', ['source' => 'test']);

    $this->get(route('credentials.verify', $verification->verification_key))
        ->assertOk()
        ->assertSee('Valid Credential')
        ->assertSee('Public Verification Key')
        ->assertSee('Issued');
});
