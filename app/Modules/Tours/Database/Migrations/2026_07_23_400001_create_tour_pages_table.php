<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Public, opt-in estate tour page config (tours.md M13). One per estate.
 * Only published pages resolve on the public surface.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->boolean('published')->default(false);
            $table->text('blurb')->nullable();
            $table->json('gallery')->nullable(); // [{path, caption}]
            $table->json('amenities')->nullable(); // ["Pool", ...]
            $table->json('virtual_tours')->nullable(); // [{kind, embed_url}]
            $table->json('contact')->nullable(); // {phone, email}
            $table->boolean('concierge_enabled')->default(true);
            $table->timestamps();

            $table->unique('estate_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_pages');
    }
};
