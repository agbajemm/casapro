<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** [T] Estate operations staff (guards, cleaners, technicians) (ops.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('role'); // guard | cleaner | technician | supervisor | other
            $table->string('phone')->nullable();
            $table->string('employment_type')->nullable(); // full_time | contract | vendor
            $table->boolean('active')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'active']);
            $table->index(['estate_id', 'role']);
        });

        // Deferred FKs from tables created before this one (MariaDB enforces
        // creation order; orchestrator integration fix).
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreign('assigned_staff_id')
                ->references('id')->on('staff_profiles')
                ->nullOnDelete();
        });

        Schema::table('ticket_assignments', function (Blueprint $table) {
            $table->foreign('staff_id')
                ->references('id')->on('staff_profiles')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_assignments', function (Blueprint $table) {
            $table->dropForeign(['staff_id']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['assigned_staff_id']);
        });

        Schema::dropIfExists('staff_profiles');
    }
};
