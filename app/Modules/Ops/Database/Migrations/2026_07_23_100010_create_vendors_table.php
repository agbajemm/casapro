<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** [T] Vendor registry with document expiry tracking (ops.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category'); // plumbing | electrical | cleaning | security | lift | other
            $table->string('contact_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('doc_status')->default('none'); // none | valid | expiring | expired
            $table->string('status')->default('active'); // active | suspended
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'category']);
            $table->index(['estate_id', 'doc_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};
