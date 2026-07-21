<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M14 channel membership (ADDENDUM_A A3). Channel access is the object-level
 * security boundary (A5). notify_level overrides the base preference per channel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channel_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('estate_id');
            $table->unsignedBigInteger('channel_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role')->default('member'); // channel_admin | member
            $table->string('joined_via')->default('manual'); // auto | manual
            $table->timestamp('muted_until')->nullable();
            $table->string('notify_level')->nullable(); // immediate|digest_hourly|digest_daily|off
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            $table->timestamps();

            $table->unique(['channel_id', 'user_id']);
            $table->index(['estate_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_members');
    }
};
