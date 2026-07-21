<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [G] Per-user TOTP 2FA state. Kept off the users table so the orchestrator-owned
 * User model needs no rewrite (docs/qa/REQUESTS.md). SECURITY.md Section 5: secret
 * encrypted at rest, recovery codes hashed (Argon2id), never reversible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_two_factors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('secret')->nullable();          // encrypted cast (active)
            $table->text('pending_secret')->nullable();  // encrypted cast (enroll, not yet confirmed)
            $table->json('recovery_codes')->nullable();  // hashed values only
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_two_factors');
    }
};
