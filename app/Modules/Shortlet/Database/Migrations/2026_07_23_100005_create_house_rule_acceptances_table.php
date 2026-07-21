<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Digital house rules acceptance with signature + timestamp (shortlet.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('house_rule_acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('signature_name');
            $table->unsignedInteger('house_rules_version')->default(1);
            $table->string('ip_address')->nullable();
            $table->timestamp('accepted_at')->useCurrent();
            $table->timestamps();

            $table->index(['estate_id', 'booking_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('house_rule_acceptances');
    }
};
