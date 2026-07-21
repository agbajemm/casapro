<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Dispute notes thread hanging off a deposit (deposits.md). Both sides post.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposit_disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deposit_id')->constrained('deposits')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('side'); // estate | resident
            $table->text('body');
            $table->timestamps();

            $table->index(['estate_id', 'deposit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposit_disputes');
    }
};
