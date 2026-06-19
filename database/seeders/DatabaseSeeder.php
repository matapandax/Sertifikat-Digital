<?php

namespace Database\Seeders;

use App\Models\CertificateGroup;
use App\Models\CertificateDesign;
use App\Models\Credential;
use App\Models\CreditTransaction;
use App\Models\Integration;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(['email' => 'test@example.com'], [
            'name' => 'Test User',
            'password' => 'password',
        ]);

        $groups = collect([
            ['external_id' => '415380', 'identifier' => 'course-v1:XuetangX+NK-RMTS', 'name' => 'Research Methods in Tourism Studies', 'credentials_count' => 4, 'last_synced_at' => '2022-10-17'],
            ['external_id' => '415428', 'identifier' => 'course-v1:XuetangX+TH-TC', 'name' => 'Tsinghua Chinese: Start Talking with 1.3', 'credentials_count' => 0, 'last_synced_at' => '2022-10-17'],
            ['external_id' => '415413', 'identifier' => 'course-v1:XuetangX+CMU', 'name' => 'Medical Immunology', 'credentials_count' => 0, 'last_synced_at' => '2022-10-17'],
            ['external_id' => '415423', 'identifier' => 'course-v1:XuetangX+NU-SE', 'name' => 'Software Engineering', 'credentials_count' => 17, 'last_synced_at' => '2022-10-17'],
            ['external_id' => '415510', 'identifier' => 'course-v1:UIIx+ECAU602101', 'name' => 'Entrepreneurship Essentials', 'credentials_count' => 86, 'last_synced_at' => '2023-01-24'],
            ['external_id' => '415511', 'identifier' => 'course-v1:UGMx+001001132020', 'name' => 'Digital Marketing Fundamentals', 'credentials_count' => 35, 'last_synced_at' => '2023-01-23'],
            ['external_id' => '415512', 'identifier' => 'course-v1:UNAIRx+SOH202', 'name' => 'Health Policy and Society', 'credentials_count' => 27, 'last_synced_at' => '2023-01-23'],
            ['external_id' => '415513', 'identifier' => 'course-v1:BINUSx+CPEN6248036', 'name' => 'Computer Engineering Practice', 'credentials_count' => 42, 'last_synced_at' => '2023-01-23'],
        ])->mapWithKeys(function (array $group) {
            $model = CertificateGroup::query()->updateOrCreate(
                ['identifier' => $group['identifier']],
                $group
            );

            return [$group['identifier'] => $model];
        });

        CertificateDesign::query()
            ->whereIn('template_key', [
                'modern-frame',
                'classic-laurel',
                'digital-circuit',
                'premium-ornate',
                'event-burst',
                'blueprint-grid',
            ])
            ->delete();

        collect([
            ['external_id' => '66790921', 'group' => 'course-v1:UIIx+ECAU602101', 'recipient_name' => 'Fadly Alan Nur Datumula', 'recipient_email' => 'fadlyalannurdatumula@gmail.com', 'status' => ['Issued', 'Recipient confirmed', 'Private link', 'LinkedIn ready', 'Opened'], 'issue_date' => '2023-01-24', 'expiry_date' => null],
            ['external_id' => '66745470', 'group' => 'course-v1:UGMx+001001132020', 'recipient_name' => 'Sugianto Wijaya', 'recipient_email' => '19013010116@student.upnjati.ac.id', 'status' => ['Issued', 'Recipient confirmed', 'Private link'], 'issue_date' => '2023-01-23', 'expiry_date' => null],
            ['external_id' => '66745583', 'group' => 'course-v1:UNAIRx+SOH202', 'recipient_name' => 'Sugianto Wijaya', 'recipient_email' => '19013010116@student.upnjati.ac.id', 'status' => ['Issued', 'Recipient confirmed', 'Opened'], 'issue_date' => '2023-01-23', 'expiry_date' => null],
            ['external_id' => '66745646', 'group' => 'course-v1:BINUSx+CPEN6248036', 'recipient_name' => 'Nabilla Azahra', 'recipient_email' => 'nazahra644@gmail.com', 'status' => ['Issued', 'Recipient confirmed', 'LinkedIn ready'], 'issue_date' => '2023-01-23', 'expiry_date' => null],
        ])->each(function (array $credential) use ($groups): void {
            Credential::query()->updateOrCreate(
                ['external_id' => $credential['external_id']],
                [
                    'certificate_group_id' => $groups[$credential['group']]->id,
                    'recipient_name' => $credential['recipient_name'],
                    'recipient_email' => $credential['recipient_email'],
                    'status' => $credential['status'],
                    'issue_date' => $credential['issue_date'],
                    'expiry_date' => $credential['expiry_date'],
                ]
            );
        });

        collect([
            ['name' => 'ICE Certificate Red Ribbon', 'template_key' => 'red-ribbon', 'paper_size' => 'US-Letter', 'orientation' => 'Landscape', 'accent' => '#ed1c2a', 'border' => 'classic'],
            ['name' => 'ICE Certificate Minimal', 'template_key' => 'minimal', 'paper_size' => 'US-Letter', 'orientation' => 'Landscape', 'accent' => '#496cff', 'border' => 'minimal'],
            ['name' => 'Formal Completion Certificate', 'template_key' => 'formal', 'paper_size' => 'A4', 'orientation' => 'Landscape', 'accent' => '#2f6f5e', 'border' => 'formal'],
            ['name' => 'Executive Gold Certificate', 'template_key' => 'executive-gold', 'paper_size' => 'US-Letter', 'orientation' => 'Landscape', 'accent' => '#b88a2e', 'border' => 'formal'],
            ['name' => 'Blue Seal Credential', 'template_key' => 'blue-seal', 'paper_size' => 'US-Letter', 'orientation' => 'Landscape', 'accent' => '#174bff', 'border' => 'classic'],
            ['name' => 'Green Academic Certificate', 'template_key' => 'green-academic', 'paper_size' => 'A4', 'orientation' => 'Landscape', 'accent' => '#1f7a5c', 'border' => 'formal'],
            ['name' => 'Modern Slate Certificate', 'template_key' => 'modern-slate', 'paper_size' => 'US-Letter', 'orientation' => 'Landscape', 'accent' => '#ff5a3d', 'border' => 'minimal'],
            ['name' => 'Premium Dark Award', 'template_key' => 'premium-dark', 'paper_size' => 'US-Letter', 'orientation' => 'Landscape', 'accent' => '#d4af37', 'border' => 'formal'],
            ['name' => 'Geometric Red Certificate', 'template_key' => 'geometric-red', 'paper_size' => 'A4', 'orientation' => 'Landscape', 'accent' => '#d82435', 'border' => 'minimal'],
        ])->each(function (array $design): void {
            $settings = collect(['accent', 'border'])
                ->mapWithKeys(fn (string $key) => array_key_exists($key, $design) ? [$key => $design[$key]] : [])
                ->all();

            foreach (array_keys($settings) as $key) {
                unset($design[$key]);
            }

            $model = CertificateDesign::query()->firstOrNew(['template_key' => $design['template_key']]);
            $model->fill($design);
            $model->settings = array_replace($model->settings ?? [], $settings);
            $model->save();
        });

        CreditTransaction::query()->firstOrCreate(
            ['type' => 'topup', 'description' => 'Initial department credit top up'],
            ['quantity' => 100, 'metadata' => ['source' => 'seed']]
        );

        Credential::query()->each(function (Credential $credential): void {
            if (! CreditTransaction::query()
                ->where('type', 'usage')
                ->where('metadata->credential_id', $credential->external_id)
                ->exists()) {
                CreditTransaction::query()->create([
                    'type' => 'usage',
                    'quantity' => -1,
                    'description' => 'Credential issued',
                    'metadata' => [
                        'credential_id' => $credential->external_id,
                        'recipient_email' => $credential->recipient_email,
                    ],
                ]);
            }
        });

        Integration::query()->where('key', 'learn'.'card')->delete();

        collect([
            ['key' => 'openedx', 'name' => 'Open edX', 'settings' => ['base_url' => '', 'client_id' => '', 'client_secret' => '', 'auto_issue' => true]],
            ['key' => 'linkedin', 'name' => 'LinkedIn', 'settings' => ['organization_id' => '', 'share_enabled' => true]],
            ['key' => 'webhook', 'name' => 'Webhook', 'settings' => ['endpoint_url' => '', 'secret' => '', 'events' => ['credential.issued']]],
        ])->each(fn (array $integration) => Integration::query()->updateOrCreate(
            ['key' => $integration['key']],
            [
                'name' => $integration['name'],
                'status' => 'disabled',
                'settings' => $integration['settings'],
            ]
        ));
    }
}
