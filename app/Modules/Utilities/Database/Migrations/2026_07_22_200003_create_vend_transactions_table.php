<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Prepaid vend transactions (utilities.md). amount is integer kobo and
 * server-priced; the vend rides the same PaymentDriver money rails. token is the
 * STS vend token from the VendingDriver.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vend_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meter_id')->constrained('meters')->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference')->unique();
            $table->string('channel'); // wallet | card | transfer
            $table->unsignedBigInteger('amount'); // kobo
            $table->decimal('units', 14, 3)->default(0);
            $table->string('token')->nullable();
            $table->string('status')->default('pending'); // pending | completed | failed
            $table->timestamps();

            $table->index(['estate_id', 'meter_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vend_transactions');
    }
};
