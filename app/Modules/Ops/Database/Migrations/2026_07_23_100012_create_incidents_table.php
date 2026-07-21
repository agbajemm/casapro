<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** [T] Incident log; may link to an SOS alert (ops.md). Photos via upload tokens. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category'); // security | fire | medical | theft | other
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('severity')->default('medium'); // low | medium | high | critical
            $table->dateTime('occurred_at')->useCurrent();
            $table->string('location')->nullable();
            $table->json('photos')->nullable();
            $table->unsignedBigInteger('sos_alert_id')->nullable();
            $table->string('status')->default('open'); // open | closed
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['estate_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
