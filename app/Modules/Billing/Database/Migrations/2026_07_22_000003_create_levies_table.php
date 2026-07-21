<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] One-off levies (transformer fund, road repair) with a fundraising target.
 * Pledges are tracked in levy_pledges. Money is integer kobo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('levies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('target_amount')->default(0); // kobo
            $table->date('due_on')->nullable();
            $table->string('status')->default('open'); // open | closed
            $table->timestamps();

            $table->index(['estate_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('levies');
    }
};
