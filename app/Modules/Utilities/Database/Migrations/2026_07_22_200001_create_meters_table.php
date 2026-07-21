<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Meter registry per unit (utilities.md). type: power, water, diesel, gas.
 * balance and low_balance_kobo are integer kobo. tariff_kobo is the price per
 * consumption unit (kobo), used to price prepaid vends server-side.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('type'); // power | water | diesel | gas
            $table->string('serial')->nullable();
            $table->string('meter_number'); // the number handed to the VendingDriver
            $table->string('label')->nullable();
            $table->string('status')->default('active'); // active | inactive
            $table->unsignedBigInteger('tariff_kobo')->default(0); // kobo per consumption unit
            $table->bigInteger('balance')->default(0); // kobo prepaid balance
            $table->unsignedBigInteger('low_balance_kobo')->default(0); // alert threshold
            $table->timestamps();

            $table->index(['estate_id', 'type']);
            $table->index(['estate_id', 'unit_id']);
            $table->unique(['estate_id', 'meter_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meters');
    }
};
