<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Dedicated virtual account per unit (Paystack DVA seam). account_number is
 * an encrypted cast (SECURITY.md 5) and never returned beyond the owning unit's
 * authorized read; a masked last-4 form is exposed otherwise.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('virtual_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->string('provider')->default('fake');
            $table->string('provider_reference')->nullable();
            $table->string('bank_name');
            $table->string('account_name');
            $table->text('account_number'); // encrypted cast
            $table->string('account_number_last4', 4);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['estate_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('virtual_accounts');
    }
};
