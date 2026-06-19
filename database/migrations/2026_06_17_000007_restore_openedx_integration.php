<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $legacyKey = 'learn'.'card';
        $legacyIntegration = DB::table('integrations')->where('key', $legacyKey)->first();

        if ($legacyIntegration) {
            DB::table('integrations')->where('key', $legacyKey)->update([
                'key' => 'openedx',
                'name' => 'Open edX',
                'status' => 'disabled',
                'settings' => json_encode([
                    'base_url' => '',
                    'client_id' => '',
                    'client_secret' => '',
                    'auto_issue' => true,
                ]),
                'last_tested_at' => null,
                'last_test_result' => null,
                'updated_at' => now(),
            ]);
        }

        DB::table('integrations')->updateOrInsert(
            ['key' => 'openedx'],
            [
                'name' => 'Open edX',
                'status' => 'disabled',
                'settings' => json_encode([
                    'base_url' => '',
                    'client_id' => '',
                    'client_secret' => '',
                    'auto_issue' => true,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        DB::table('integrations')->where('key', $legacyKey)->delete();
        DB::table('credential_events')->whereIn('type', [
            $legacyKey.'_sync_queued',
            $legacyKey.'_sync_failed',
            $legacyKey.'_sync_skipped',
        ])->delete();
    }

    public function down(): void
    {
        DB::table('integrations')->where('key', 'openedx')->delete();
    }
};
