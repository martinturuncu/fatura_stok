<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aylık has düzeltmesi: o ayın "Toplam Eldeki Has"ına eklenen + / − değer
 * (sayım farkı, fire vb.). Sonraki aylara devirle geçer. Ay başına tek kayıt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_duzeltmeler', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('yil');
            $table->unsignedTinyInteger('ay');
            $table->decimal('has_gram', 12, 4)->default(0); // + ya da −
            $table->string('aciklama', 255)->nullable();
            $table->timestamps();
            $table->unique(['yil', 'ay']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_duzeltmeler');
    }
};
