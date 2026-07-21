<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Recurring courier shortcuts for a resident (deliveries.md 2.1, C5). NO-TENANT and
 * owner-only: these belong to the user (the /me group), not an estate, so a resident
 * carries their saved vendors across the estates they hold. Soft-deleted so a
 * removed vendor keeps referential history on past deliveries.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('label');
            $table->string('default_preference')->default('call_me'); // leave_at_gate|call_me|hand_to_staff
            $table->softDeletes();
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_vendors');
    }
};
