<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('building_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label');
            $table->string('floor')->nullable();
            $table->string('type')->nullable(); // studio | 1br | 2br | 3br | maisonette | penthouse | ...
            $table->decimal('sqm', 8, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['estate_id', 'building_id', 'label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
