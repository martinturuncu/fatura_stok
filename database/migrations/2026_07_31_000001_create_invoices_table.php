<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 10); // satis | gelen
            $table->string('fatura_cinsi', 20); // E-FATURA | E-ARŞİV
            $table->string('fatura_tipi', 30)->nullable(); // ÖZEL MATRAH | İSTİSNA
            $table->date('tarih')->index();
            $table->string('fatura_no', 40);
            $table->unsignedTinyInteger('ayar')->nullable();
            $table->decimal('gram', 12, 3)->default(0);
            $table->decimal('milyem', 7, 4)->nullable();
            $table->decimal('has_gram', 12, 4)->default(0);
            $table->decimal('altin_tutar', 14, 2)->default(0);
            $table->decimal('iscilik_tutar', 14, 2)->default(0);
            $table->decimal('kdv_tutar', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('satis_yeri', 60)->nullable();
            $table->string('firma', 120)->nullable();
            $table->string('alici', 120)->nullable();
            $table->boolean('iptal')->default(false);
            $table->string('source', 10)->default('manuel'); // pdf | manuel
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->unique(['direction', 'fatura_cinsi', 'fatura_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
