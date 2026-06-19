<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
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
    }

    public function down(): void
    {
        DB::table('integrations')->where('key', 'openedx')->delete();
    }
};
