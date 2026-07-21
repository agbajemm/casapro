<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** [T] Asset registry: lifts, gensets, pumps, fire, HVAC (ops.md). Soft delete. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category'); // lift | genset | pump | fire | hvac | other
            $table->string('serial')->nullable();
            $table->string('location')->nullable();
            $table->date('warranty_expires_at')->nullable();
            $table->string('status')->default('active'); // active | out_of_service | retired
            $table->json('meta')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['estate_id', 'category']);
            $table->index(['estate_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
