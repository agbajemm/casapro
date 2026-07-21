<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Tour request from a prospect (tours.md). Returns only an opaque reference,
 * never an enumerable id or echoed PII. Source is the public form or the
 * concierge lead capture. Scheduling issues a gate pre-clearance code (Access).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('reference')->unique(); // TR-XXXX opaque
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->json('preferred_dates')->nullable();
            $table->text('message')->nullable();
            $table->string('source')->default('form'); // form | concierge
            $table->string('status')->default('new'); // new | scheduled | declined
            $table->foreignId('slot_id')->nullable()->constrained('tour_slots')->nullOnDelete();
            $table->date('visit_date')->nullable();
            $table->string('visit_window')->nullable();
            $table->string('preclearance_ref')->nullable();
            $table->string('decline_reason')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_requests');
    }
};
