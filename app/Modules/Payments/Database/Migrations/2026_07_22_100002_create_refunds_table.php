<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Refunds against a payment (billing.md). Behind an approval gate plus
 * step-up (SECURITY.md 3). amount is integer kobo. Every refund writes an audit
 * row and, on success, a debit wallet entry.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('payout_account_id')->nullable()->constrained('payout_accounts')->nullOnDelete();
            $table->unsignedBigInteger('amount'); // kobo
            $table->string('reason')->nullable();
            $table->string('status')->default('pending'); // pending | success | failed
            $table->string('provider_reference')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'payment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
