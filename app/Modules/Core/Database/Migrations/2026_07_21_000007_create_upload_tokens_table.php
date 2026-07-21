<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [G] Two-step upload tokens (core.md 3.11, SECURITY.md Section 10). Single-use,
 * user-bound, scope-bound, 15-minute expiry. A scope mismatch on the consuming
 * mutation is a 422 (SEC-P2-13).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upload_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('estate_id')->nullable();
            $table->string('scope');
            $table->string('claimed_mime')->nullable();
            $table->unsignedBigInteger('max_bytes');
            $table->string('stored_path')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('expires_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upload_tokens');
    }
};
