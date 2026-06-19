<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credential_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('block_index')->unique();
            $table->string('event_type')->default('issued');
            $table->string('payload_hash', 64);
            $table->string('previous_hash', 64);
            $table->string('block_hash', 64)->unique();
            $table->timestamp('issued_at');
            $table->timestamps();

            $table->index(['credential_id', 'issued_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_blocks');
    }
};
