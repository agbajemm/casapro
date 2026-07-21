<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Payout destinations for deposit refunds and transfers (billing.md,
 * SECURITY.md 5). account_number is an encrypted cast; only a masked last-4 form
 * is ever returned. Create and change are step-up gated and audited.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payout_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('scope')->default('estate'); // estate | unit
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('bank_code');
            $table->string('account_name');
            $table->text('account_number'); // encrypted cast
            $table->string('account_number_last4', 4);
            $table->boolean('verified')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estate_id', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_accounts');
    }
};
