<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Itemized deduction with photo evidence (deposits.md M11). Evidence is a
 * private-disk media reference array {path, kind}. IDEMPOTENT on create so a
 * double-submit cannot post two (SEC-P2-08). amount integer kobo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposit_deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deposit_id')->constrained('deposits')->cascadeOnDelete();
            $table->foreignId('inspection_id')->nullable()->constrained('inspections')->nullOnDelete();
            $table->string('reason');
            $table->unsignedBigInteger('amount_kobo');
            $table->json('evidence')->nullable(); // [{path, kind}]
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estate_id', 'deposit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposit_deductions');
    }
};
