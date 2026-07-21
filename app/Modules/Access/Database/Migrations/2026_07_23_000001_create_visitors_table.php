<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Optional visitor profile attached to an access code (access.md 2.1). Photo
 * passes the upload pipeline (EXIF GPS stripped); only a private-disk path is
 * stored and served via short-TTL signed URLs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('phone', 20)->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'created_by']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};
