<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Community marketplace listings (community.md). description is sanitized rich
 * text; photos reference upload tokens. Moderation moves status to hidden/removed
 * (invisible to residents). Soft-deleted by an owner or a moderator.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_kobo')->nullable();
            $table->json('photos')->nullable();
            $table->string('status')->default('approved'); // approved | hidden | removed
            $table->unsignedInteger('reports_count')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['estate_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_listings');
    }
};
