<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M14 message reports (ADDENDUM_A A3). Feeds the channel-admin moderation queue;
 * ai_triage holds the degradable fast-tier classification (category, severity).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('estate_id');
            $table->unsignedBigInteger('message_id');
            $table->unsignedBigInteger('reporter_id');
            $table->string('reason');
            $table->json('ai_triage')->nullable();
            $table->string('status')->default('open'); // open | reviewing | actioned | dismissed
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index('message_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_reports');
    }
};
