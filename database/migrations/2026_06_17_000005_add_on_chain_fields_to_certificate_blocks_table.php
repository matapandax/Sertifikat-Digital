<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificate_blocks', function (Blueprint $table) {
            $table->string('chain_network')->nullable()->after('block_hash');
            $table->unsignedInteger('chain_id')->nullable()->after('chain_network');
            $table->string('chain_status')->default('pending')->after('chain_id');
            $table->string('chain_tx_hash')->nullable()->unique()->after('chain_status');
            $table->string('chain_explorer_url')->nullable()->after('chain_tx_hash');
            $table->text('chain_payload')->nullable()->after('chain_explorer_url');
            $table->text('chain_error')->nullable()->after('chain_payload');
            $table->timestamp('anchored_at')->nullable()->after('chain_error');

            $table->index(['chain_status', 'anchored_at']);
        });
    }

    public function down(): void
    {
        Schema::table('certificate_blocks', function (Blueprint $table) {
            $table->dropIndex(['chain_status', 'anchored_at']);
            $table->dropUnique(['chain_tx_hash']);
            $table->dropColumn([
                'chain_network',
                'chain_id',
                'chain_status',
                'chain_tx_hash',
                'chain_explorer_url',
                'chain_payload',
                'chain_error',
                'anchored_at',
            ]);
        });
    }
};
