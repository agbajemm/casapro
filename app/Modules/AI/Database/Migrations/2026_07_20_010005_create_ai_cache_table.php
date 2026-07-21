<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * App-layer AI cache (PLAYBOOK 7B.6). Keyed on
 * sha256(model + prompt_version + input_hash) so deterministic tasks (same photo
 * OCR, same translation, same document extraction) never hit the API twice.
 * TTL plus a bypass flag for deliberate regeneration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_cache', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('cache_key', 64);
            $table->string('model');
            $table->string('prompt_version');
            $table->longText('value'); // JSON-encoded result
            $table->boolean('bypass')->default(false);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['estate_id', 'cache_key']);
            $table->index(['estate_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_cache');
    }
};
