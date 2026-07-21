<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Time-boxed 6-digit + QR access codes (access.md 2.1, SECURITY.md 5).
 * `code` is an encrypted cast; `code_hash` is a keyed HMAC lookup so the gate can
 * find a typed code in constant work without decrypting every row. `qr_token` is
 * never stored plaintext: `qr_token_hash` is the lookup for a signed token whose
 * signature is re-derived and constant-time compared at verify.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->unsignedBigInteger('occupancy_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('visitor_id')->nullable()->constrained('visitors')->nullOnDelete();

            $table->string('type');    // single | multi | recurring
            $table->string('purpose'); // visitor | move | tour | stayer

            $table->text('code');                 // encrypted cast (6-digit)
            $table->string('code_hash', 64);      // keyed HMAC lookup
            $table->string('qr_token_hash', 64);  // lookup for the signed QR token

            $table->string('status')->default('active'); // active | revoked | expired
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->json('schedule')->nullable(); // recurring: {days, from, to}
            $table->unsignedInteger('uses')->default(0);
            $table->unsignedInteger('max_uses')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'code_hash']);
            $table->index(['estate_id', 'qr_token_hash']);
            $table->index(['estate_id', 'occupancy_id']);
            $table->index(['estate_id', 'unit_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_codes');
    }
};
