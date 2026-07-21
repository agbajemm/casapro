<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** [T] Per-person muster check-in (QR or manual), marks a person/unit safe. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('muster_check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('muster_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name')->nullable();
            $table->string('method')->default('manual'); // qr | manual
            $table->boolean('safe')->default(true);
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('checked_at')->useCurrent();
            $table->timestamps();

            $table->index(['estate_id', 'muster_id']);
            $table->unique(['muster_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('muster_check_ins');
    }
};
