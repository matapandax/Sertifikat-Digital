<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credential_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credential_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('verification_key')->unique();
            $table->string('status')->default('valid');
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revocation_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'verified_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credential_verifications');
    }
};
