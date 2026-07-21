<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Double-entry ledger (SECURITY.md 9, billing.md). Append-only over the API;
 * written only by services (invoice posting, payment reconciliation, refunds).
 * amount is integer kobo and always positive; entry_type carries the sign.
 * balance_after is the running wallet balance after this entry is applied.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->string('entry_type'); // credit | debit | hold | release
            $table->unsignedBigInteger('amount'); // kobo, positive magnitude
            $table->string('reference'); // e.g. invoice:4821, payment:90210, refund:12
            $table->bigInteger('balance_after'); // kobo running balance
            $table->json('meta')->nullable();
            $table->timestamp('posted_at')->useCurrent();
            $table->timestamps();

            $table->index(['estate_id', 'wallet_id', 'id']);
            $table->index(['reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_entries');
    }
};
