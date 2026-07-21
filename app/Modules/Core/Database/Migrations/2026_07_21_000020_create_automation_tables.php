<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Automation Core (PLAYBOOK 7A). automation_rules hold triggers/conditions/
 * actions; automation_runs are the full audit of every firing; approvals is the
 * console inbox for actions marked requires_approval.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('trigger');            // dotted event name, e.g. occupancy.closing
            $table->json('conditions')->nullable();
            $table->json('actions')->nullable();
            $table->string('status')->default('active'); // active | paused
            $table->boolean('is_stock')->default(false);
            $table->unsignedInteger('throttle_window')->nullable(); // seconds
            $table->timestamp('last_fired_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'trigger', 'status']);
        });

        Schema::create('automation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('automation_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->string('trigger');
            $table->json('trigger_snapshot')->nullable();
            $table->json('actions_executed')->nullable();
            $table->string('outcome')->default('completed'); // completed | throttled | failed | pending_approval
            $table->string('actor')->default('system');
            $table->timestamps();

            $table->index(['estate_id', 'trigger']);
            $table->index(['estate_id', 'outcome']);
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('automation_run_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->json('payload')->nullable();
            $table->string('required_role');       // role that may approve
            $table->boolean('requires_step_up')->default(false);
            $table->string('status')->default('pending'); // pending | approved | denied
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamp('sla_nudge_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('automation_runs');
        Schema::dropIfExists('automation_rules');
    }
};
