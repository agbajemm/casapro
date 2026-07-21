<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M14 mentions (ADDENDUM_A A3). Structured rows, never parsed from free text, so
 * authorship cannot be spoofed. is_everyone rows are channel_admin gated (A5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_mentions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('estate_id');
            $table->unsignedBigInteger('message_id');
            $table->unsignedBigInteger('mentioned_user_id')->nullable();
            $table->boolean('is_everyone')->default(false);
            $table->timestamps();

            $table->index('message_id');
            $table->index('mentioned_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_mentions');
    }
};
