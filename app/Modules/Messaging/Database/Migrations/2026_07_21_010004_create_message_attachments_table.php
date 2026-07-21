<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M14 message attachments (ADDENDUM_A A3). Written from consumed upload tokens
 * (SECURITY.md upload pipeline). Reads go through short-TTL, membership-checked
 * signed URLs, never a raw path.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('estate_id');
            $table->unsignedBigInteger('message_id');
            $table->string('path');
            $table->string('mime');
            $table->unsignedBigInteger('bytes')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index('message_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_attachments');
    }
};
