<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [G] Idempotency store for money and credential mutations (SECURITY.md 8).
 * key_hash = sha256(Idempotency-Key + user_id + route). request_hash pins the
 * normalized body so a same-key different-body request is a 409. The stored
 * response is replayed within 24h with meta.idempotent_replay: true.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key_hash', 64)->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('route');
            $table->string('request_hash', 64);
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->json('response_body')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
