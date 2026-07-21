<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Estate handbook pages (community.md). Addressed by slug; body is sanitized rich
 * text edited by managers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handbook_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            $table->string('title');
            $table->text('body')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['estate_id', 'slug']);
            $table->index(['estate_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handbook_pages');
    }
};
