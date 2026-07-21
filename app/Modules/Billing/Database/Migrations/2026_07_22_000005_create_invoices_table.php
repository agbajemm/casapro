<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Invoices (billing.md). amount and balance are integer kobo, both computed
 * server-side from invoice_items. A client-sent amount is never trusted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('cycle_id')->nullable()->constrained('billing_cycles')->nullOnDelete();
            $table->foreignId('levy_id')->nullable()->constrained('levies')->nullOnDelete();
            $table->string('status')->default('issued'); // draft | issued | partial | paid | overdue | void
            $table->unsignedBigInteger('amount'); // kobo, sum of items
            $table->bigInteger('balance'); // kobo remaining (can be 0)
            $table->unsignedBigInteger('penalty_accrued')->default(0); // kobo
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['estate_id', 'unit_id']);
            $table->index(['estate_id', 'cycle_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
