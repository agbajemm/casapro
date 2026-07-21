<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [G] In-app notification feed. Bigint id supports the contract's numeric
 * ?after_id delta polling (core.md 3.10). notifiable is the global user, so
 * the row is global (GLOBAL_TABLES.md notifications) with a nullable estate_id
 * for display context. The shared stack other modules write through.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('estate_id')->nullable();
            $table->string('category')->default('community'); // money | access | community | security
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('deep_link')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'read_at']);
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
