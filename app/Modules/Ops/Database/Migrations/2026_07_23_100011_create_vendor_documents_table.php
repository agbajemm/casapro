<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** [T] Vendor compliance documents; expiry drives 30/7/1 day alerts (ops.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->string('kind')->nullable(); // insurance | license | certificate | other
            $table->string('upload_token')->nullable();
            $table->string('file_ref')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('status')->default('valid'); // valid | expiring | expired
            $table->timestamps();

            $table->index(['estate_id', 'vendor_id']);
            $table->index(['estate_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_documents');
    }
};
