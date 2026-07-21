<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Move-in / move-out checklist flows (identity.md 2.3). Steps progress as a
 * json list; move_flow.completed for a move_in triggers the provisioning stack.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('move_flows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('occupancy_id');
            $table->string('type'); // move_in | move_out
            $table->json('steps');  // [{key,state,note,photo_path}]
            $table->string('status')->default('in_progress'); // in_progress | completed
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'occupancy_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('move_flows');
    }
};
