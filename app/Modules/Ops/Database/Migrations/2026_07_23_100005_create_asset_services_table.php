<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** [T] Service history for an asset (ops.md). cost is integer kobo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->dateTime('serviced_at')->useCurrent();
            $table->string('performed_by')->nullable();
            $table->unsignedBigInteger('cost')->default(0); // kobo
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'asset_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_services');
    }
};
