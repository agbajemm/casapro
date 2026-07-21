<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Maintenance tickets (ops.md). SLA respond_by/resolve_by/breached ride on the
 * row; rating captured on close. Photos reference upload tokens. Money is kobo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('reference')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('category');
            $table->string('priority')->default('normal'); // low | normal | high | emergency
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status')->default('open'); // open | in_progress | resolved | closed
            // FK added in the staff_profiles migration (created later; MariaDB
            // enforces creation order, orchestrator integration fix).
            $table->unsignedBigInteger('assigned_staff_id')->nullable()->index();
            $table->unsignedBigInteger('assigned_vendor_id')->nullable();
            $table->dateTime('respond_by')->nullable();
            $table->dateTime('resolve_by')->nullable();
            $table->boolean('breached')->default(false);
            $table->unsignedTinyInteger('rating_stars')->nullable();
            $table->text('rating_note')->nullable();
            $table->dateTime('rated_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->unsignedBigInteger('sos_alert_id')->nullable();
            $table->json('photos')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['estate_id', 'reported_by']);
            $table->index(['estate_id', 'unit_id']);
            $table->index(['estate_id', 'category', 'priority']);
            $table->unique(['estate_id', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
