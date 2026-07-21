<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * push_held_items: the quiet-hours hold queue (Addendum B B2, push.md Section 4).
 * A non-urgent push generated inside a user's quiet window is queued here instead
 * of pushed live; the morning summary sweep coalesces a user's overnight items
 * into one summary push at window end and stamps released_at + summary_ref.
 *
 * MariaDB 10.4 note: held_at is non-nullable, so it is pinned with useCurrent().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_held_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('estate_id')->nullable();
            $table->string('category', 40);
            $table->string('collapse_key')->nullable();
            $table->string('notification_id')->nullable();
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->string('route')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('held_at')->useCurrent();
            $table->timestamp('released_at')->nullable();
            $table->string('summary_ref')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'released_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_held_items');
    }
};
