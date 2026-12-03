<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_baslangic', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('ayar')->unique();
            $table->decimal('gram', 12, 3)->default(0);
            $table->decimal('milyem', 7, 4)->nullable();
            $table->decimal('has_gram', 12, 4)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_baslangic');
    }
};
