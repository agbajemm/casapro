<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Resident invitations (identity.md 2.4). Token stored hashed and single-use;
 * never re-exposed on later GETs; invalidated by revoke.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('occupancy_id')->nullable();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email');
            $table->string('name')->nullable();
            $table->string('role')->default('tenant');
            $table->string('token_hash', 96);
            $table->string('status')->default('pending'); // pending | accepted | revoked | expired
            $table->unsignedBigInteger('invited_by')->nullable();
            $table->unsignedBigInteger('accepted_user_id')->nullable();
            $table->timestamp('expires_at')->useCurrent();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
