<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Read-only penalty rule config (billing.md). Basis: percent of balance or a
 * flat kobo charge, applied after a grace window on overdue invoices.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penalty_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('basis')->default('percent'); // percent | flat
            $table->unsignedInteger('rate_bps')->default(0); // basis points when percent (100 = 1%)
            $table->unsignedBigInteger('flat_amount')->default(0); // kobo when flat
            $table->unsignedSmallInteger('grace_days')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['estate_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penalty_rules');
    }
};
