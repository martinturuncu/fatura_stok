<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gider_pusulalari', function (Blueprint $table) {
            $table->id();
            $table->date('tarih')->index();
            $table->string('pusula_no', 40)->nullable();
            $table->unsignedTinyInteger('ayar')->nullable();
            $table->decimal('gram', 12, 3)->default(0);
            $table->decimal('milyem', 7, 4)->nullable();
            $table->decimal('has_gram', 12, 4)->default(0);
            $table->decimal('altin_tutar', 14, 2)->default(0);
            $table->decimal('iscilik_tutar', 14, 2)->default(0);
            $table->decimal('kdv_tutar', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('cinsi', 60)->nullable(); // İADE, İADE HAVALE, İADE DİANORA...
            $table->date('fatura_tarihi')->nullable(); // iade edilen faturanın tarihi
            $table->string('fatura_no', 40)->nullable(); // iade edilen faturanın numarası
            $table->boolean('iptal')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gider_pusulalari');
    }
};
