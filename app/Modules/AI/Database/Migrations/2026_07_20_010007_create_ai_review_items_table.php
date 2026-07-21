<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Vision-automation review queue (PLAYBOOK 7A). Every vision automation is
 * assistive, confidence-scored and human-confirmed for consequential outcomes.
 * High confidence may auto-apply (recorded here as auto_applied); low confidence
 * routes to a review queue rendered by the owning module (B2/B3/B4/B5). No
 * barrier opens and no money moves on vision alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_review_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // meter_snap|plate_glance|id_intake|expense_snap|document_intake|incident_snap|inspection
            $table->string('status')->default('pending'); // pending|approved|rejected|auto_applied
            $table->decimal('confidence', 4, 3)->nullable(); // 0.000..1.000
            $table->json('payload')->nullable(); // extracted structured data
            $table->string('image_ref')->nullable(); // private-disk path (pipeline output)
            $table->nullableMorphs('subject'); // the created domain row, when applied
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estate_id', 'type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_review_items');
    }
};
