<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Verifiable resident badge (badge.md, SECURITY.md 5, 8A.2). One badge per
 * active occupancy. `token_seed` is a per-badge HMAC key (encrypted cast); the
 * current token is HMAC(seed, badge_id|rotated_at) and never stored plaintext.
 * `token_hash` / `prev_token_hash` are lookups for O(1) public verify with a short
 * overlap grace. On occupancy close the seed and both hashes are cleared so every
 * past token fails verification instantly (die-on-close guarantee).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('occupancy_id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('photo_path')->nullable();
            $table->text('token_seed')->nullable();        // encrypted per-badge HMAC key
            $table->string('token_hash', 64)->nullable();  // current token lookup
            $table->string('prev_token_hash', 64)->nullable(); // overlap-grace lookup

            $table->string('status')->default('ACTIVE'); // ACTIVE | REVOKED
            $table->timestamp('issued_at')->useCurrent();
            $table->timestamp('rotated_at')->useCurrent();
            $table->timestamp('token_rotates_at')->nullable();
            $table->timestamps();

            $table->unique(['occupancy_id']);
            $table->index(['estate_id', 'user_id']);
            $table->index('token_hash');
            $table->index('prev_token_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badges');
    }
};
