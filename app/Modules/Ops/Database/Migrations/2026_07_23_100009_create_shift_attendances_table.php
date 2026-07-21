<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Clock-in/out attendance rows (ops.md). Records the recorded lat/lng, the QR
 * token, and geofence_ok. An out-of-perimeter attempt still records the row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff_profiles')->cascadeOnDelete();
            $table->string('direction'); // in | out
            $table->dateTime('recorded_at')->useCurrent();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->boolean('geofence_ok')->default(true);
            $table->string('qr_token')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'shift_id']);
            $table->index(['estate_id', 'staff_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_attendances');
    }
};
