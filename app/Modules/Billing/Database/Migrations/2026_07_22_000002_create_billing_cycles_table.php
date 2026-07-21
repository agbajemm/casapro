<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Billing cycles (B2, billing.md). A cycle binds a plan to a period and,
 * when generated, fans out invoices to units. Frequency: monthly, quarterly,
 * annual.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('billing_plan_id')->constrained('billing_plans')->cascadeOnDelete();
            $table->string('label');
            $table->string('frequency'); // monthly | quarterly | annual
            $table->date('period_start');
            $table->date('period_end');
            $table->date('due_on');
            $table->string('status')->default('draft'); // draft | generating | generated
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_cycles');
    }
};
