<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Document vault (community.md). scope is estate (all residents) or unit (only
 * that unit's active occupants). Served via short-TTL signed URLs; the binary lives
 * on the private disk referenced by stored_path.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('scope')->default('estate'); // estate | unit
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('name');
            $table->string('stored_path')->nullable();
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['estate_id', 'scope']);
            $table->index(['estate_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
