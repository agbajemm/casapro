<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Per-unit wallet. balance is the derived cache of the double-entry ledger
 * in wallet_entries (SECURITY.md 9: sum of entries equals balance). hold is the
 * amount reserved and never negative. All integer kobo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->bigInteger('balance')->default(0); // kobo, may be negative (arrears)
            $table->unsignedBigInteger('hold')->default(0); // kobo, never negative
            $table->timestamps();

            $table->unique(['estate_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
