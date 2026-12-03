<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ayar bazlı eski kayıtların has toplamı tek satıra taşınır
        $toplamHas = (float) DB::table('stok_baslangic')->sum('has_gram');

        Schema::drop('stok_baslangic');

        Schema::create('stok_baslangic', function (Blueprint $table) {
            $table->id();
            $table->decimal('has_gram', 12, 4)->default(0);
            $table->timestamps();
        });

        if ($toplamHas != 0.0) {
            DB::table('stok_baslangic')->insert([
                'has_gram' => $toplamHas,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_baslangic');

        Schema::create('stok_baslangic', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('ayar')->unique();
            $table->decimal('gram', 12, 3)->default(0);
            $table->decimal('milyem', 7, 4)->nullable();
            $table->decimal('has_gram', 12, 4)->default(0);
            $table->timestamps();
        });
    }
};
