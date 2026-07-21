<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Per-estate, per-day, per-surface token metering (PLAYBOOK 7B.1, 7B.7). Feeds
 * the HQ metering read (owned as data by B6, rendered by B1's HQ console) and is
 * the future usage-billing rail. cache_read_tokens / cache_write_tokens expose
 * the cache hit rate; batch_tokens exposes the batch (half-price) share.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_usage_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->date('usage_date');
            $table->string('surface');
            $table->string('model');
            $table->unsignedBigInteger('input_tokens')->default(0);
            $table->unsignedBigInteger('output_tokens')->default(0);
            $table->unsignedBigInteger('cache_read_tokens')->default(0);
            $table->unsignedBigInteger('cache_write_tokens')->default(0);
            $table->unsignedBigInteger('batch_tokens')->default(0);
            $table->unsignedInteger('request_count')->default(0);
            $table->timestamps();

            $table->unique(['estate_id', 'usage_date', 'surface', 'model'], 'ai_usage_daily_unique');
            $table->index(['estate_id', 'usage_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_daily');
    }
};
