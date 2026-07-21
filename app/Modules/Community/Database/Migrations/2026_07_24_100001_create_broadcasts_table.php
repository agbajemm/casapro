<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Broadcasts (community.md). Composed once as a draft, sent to in-app + email.
 * The segment json holds building_ids/roles/arrears; the recipient list is computed
 * server-side on send and never stored on the row. Body is sanitized rich text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('broadcasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('body')->nullable();
            $table->json('segment')->nullable();
            $table->string('status')->default('draft'); // draft | sent
            $table->unsignedInteger('recipient_count')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['estate_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('broadcasts');
    }
};
