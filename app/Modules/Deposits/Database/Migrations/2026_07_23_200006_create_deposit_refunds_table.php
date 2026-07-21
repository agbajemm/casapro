<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Deposit refund via PaymentDriver transfer or a manual mark (deposits.md).
 * Behind approval gate + step-up (SECURITY.md 3); every refund is audited.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposit_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deposit_id')->constrained('deposits')->cascadeOnDelete();
            $table->string('method'); // transfer | manual
            $table->unsignedBigInteger('amount_kobo');
            $table->foreignId('payout_account_id')->nullable();
            $table->string('refund_reference')->nullable();
            $table->text('note')->nullable();
            $table->string('status')->default('pending'); // pending | success | failed
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'deposit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposit_refunds');
    }
};
