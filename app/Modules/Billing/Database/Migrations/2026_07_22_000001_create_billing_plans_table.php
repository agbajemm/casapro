<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Service charge plans (B2, billing.md). Basis drives how an invoice line is
 * priced: fixed per unit, per sqm, or per unit-type. Money is integer kobo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('basis'); // fixed | per_sqm | per_unit_type
            $table->unsignedBigInteger('unit_price'); // kobo (per unit, per sqm, or per matched unit_type)
            $table->string('unit_type')->nullable(); // set when basis = per_unit_type
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['estate_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_plans');
    }
};
