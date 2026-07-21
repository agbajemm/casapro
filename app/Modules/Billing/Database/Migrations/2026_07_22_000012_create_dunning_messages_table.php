<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Individual dunning drafts against an overdue invoice. B6's AI Collections
 * Agent writes drafts here through the DunningDraftService seam; B2 owns the
 * approval flow (levels 3 to 5 manager approve with step-up) and the row-locked
 * send. source records manual vs ai authorship.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dunning_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('dunning_sequence_id')->nullable()->constrained('dunning_sequences')->nullOnDelete();
            $table->unsignedTinyInteger('tone_level'); // 1..5
            $table->string('channel')->default('email'); // email | sms | whatsapp | in_app
            $table->string('subject')->nullable();
            $table->text('body');
            $table->string('status')->default('draft'); // draft | approved | sent | rejected
            $table->string('source')->default('ai'); // ai | manual
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['estate_id', 'tone_level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dunning_messages');
    }
};
