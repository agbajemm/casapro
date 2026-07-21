<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Invoice line items. amount = quantity * unit_price, computed server-side.
 * All money is integer kobo; quantity is stored as an integer of the basis unit
 * (sqm rounded, or 1 for fixed lines).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->string('label');
            $table->string('basis')->default('fixed'); // fixed | per_sqm | per_unit_type
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_price'); // kobo
            $table->unsignedBigInteger('amount'); // kobo = quantity * unit_price
            $table->timestamps();

            $table->index(['estate_id', 'invoice_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
