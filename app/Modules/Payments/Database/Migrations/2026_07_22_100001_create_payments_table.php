<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Payment attempts and their reconciled outcomes (billing.md). amount is
 * integer kobo, computed server-side from the invoice, never from client input.
 * reference is the unique idempotent handle carried to the PaymentDriver.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference')->unique();
            $table->string('provider')->default('fake');
            $table->string('provider_reference')->nullable();
            $table->string('channel'); // card | transfer | wallet
            $table->unsignedBigInteger('amount'); // kobo
            $table->unsignedBigInteger('amount_refunded')->default(0); // kobo
            $table->string('status')->default('pending'); // pending | success | failed | refunded | partially_refunded
            $table->string('authorization_url')->nullable();
            $table->string('purpose')->default('invoice'); // invoice | vend | levy
            $table->json('meta')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['estate_id', 'invoice_id']);
            $table->index(['provider_reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
