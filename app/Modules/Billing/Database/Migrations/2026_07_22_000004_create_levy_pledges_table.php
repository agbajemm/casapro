<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Resident pledges against a levy. amount is integer kobo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('levy_pledges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('levy_id')->constrained('levies')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('amount'); // kobo
            $table->string('status')->default('pledged'); // pledged | fulfilled | cancelled
            $table->timestamp('pledged_at')->useCurrent();
            $table->timestamps();

            $table->index(['estate_id', 'levy_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('levy_pledges');
    }
};
