<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] AI Inspection Comparator output attach point (deposits.md). B6 writes the
 * findings JSON via the InspectionReports seam; B5 owns the row and renders it
 * "AI-assisted, subject to manager confirmation". Advisory only, never mutates
 * the ledger. Degrades to an empty findings set with no AI key.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inspection_id')->nullable()->constrained('inspections')->nullOnDelete();
            $table->foreignId('move_in_inspection_id')->nullable();
            $table->foreignId('move_out_inspection_id')->nullable();
            // queued | ready | disabled
            $table->string('status')->default('queued');
            $table->string('model')->nullable();
            $table->string('label')->default('AI-assisted assessment, subject to manager confirmation');
            $table->json('findings')->nullable();
            $table->text('summary')->nullable();
            $table->string('generated_by')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'inspection_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_reports');
    }
};
