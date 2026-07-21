<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M14 messages (ADDENDUM_A A3). Body up to 4,000 chars; reply_to_id light
 * threading; kind user|system; soft delete renders a tombstone; pinned_at pins.
 * MariaDB 10.4: created_at uses useCurrent so the non-nullable timestamp is valid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('estate_id');
            $table->unsignedBigInteger('channel_id');
            $table->unsignedBigInteger('sender_user_id')->nullable(); // null for system
            $table->text('body')->nullable();
            $table->unsignedBigInteger('reply_to_id')->nullable();
            $table->string('kind')->default('user'); // user | system
            $table->string('idempotency_key')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('pinned_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();

            $table->index(['channel_id', 'id']);
            $table->index(['channel_id', 'pinned_at']);
            $table->unique(['channel_id', 'sender_user_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
