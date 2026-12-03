<?php

use App\Models\Invoice;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_kalemler', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->unsignedTinyInteger('ayar')->nullable();
            $table->decimal('gram', 12, 3)->default(0);
            $table->decimal('milyem', 7, 4)->nullable();
            $table->decimal('has_gram', 12, 4)->default(0);
            $table->decimal('altin_tutar', 14, 2)->default(0);
            $table->timestamps();
        });

        // Mevcut faturalar tek kalemli: fatura alanlarından kalem üret
        foreach (DB::table('invoices')->get() as $f) {
            DB::table('invoice_kalemler')->insert([
                'invoice_id' => $f->id,
                'ayar' => $f->ayar,
                'gram' => $f->gram,
                'milyem' => $f->milyem,
                'has_gram' => $f->has_gram,
                'altin_tutar' => $f->altin_tutar,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_kalemler');
    }
};
