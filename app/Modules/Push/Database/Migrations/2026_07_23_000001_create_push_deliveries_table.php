<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * push_deliveries: the observability log for the FCM rail (Addendum B B2, push.md
 * Section 5). One row per attempted delivery to one device, plus rows for
 * quiet-hours holds, morning summaries, and pruned tokens. Title and body are the
 * redaction-safe rendered template output (SECURITY.md B3): no balances, codes,
 * passwords, OTPs, or private bodies are ever written here (checklist item 19).
 *
 * MariaDB 10.4 note: the only non-nullable timestamps are Laravel's own created_at
 * and updated_at (nullable by default), so no useCurrent pin is required here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_deliveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('estate_id')->nullable();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('user_device_id')->nullable();
            $table->string('notification_id')->nullable();
            $table->string('category', 40);
            $table->string('collapse_key')->nullable();
            // sent | delivered | held | coalesced | summary | pruned | failed | skipped
            $table->string('status', 20);
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->string('route')->nullable();
            $table->unsignedInteger('ttl')->nullable();
            $table->string('provider_error')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index('collapse_key');
            $table->index('notification_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_deliveries');
    }
};
