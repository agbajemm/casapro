<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Append-only, tamper-evident audit trail (SECURITY.md Section 11).
 * estate_id is nullable for HQ-level actions. The runtime DB user has no
 * UPDATE/DELETE grant in production (grant script in the deploy runbook).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_kind')->default('user'); // user | system | hq_admin
            $table->unsignedBigInteger('on_behalf_of')->nullable(); // impersonation target
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('payload')->nullable();
            $table->char('prev_hash', 64);
            $table->char('row_hash', 64)->unique();
            $table->unsignedBigInteger('anchor_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['estate_id', 'created_at']);
            $table->index(['action']);
            $table->index(['subject_type', 'subject_id']);
            $table->index(['actor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
