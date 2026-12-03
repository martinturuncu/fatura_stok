<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aynı fatura no farklı tarihlerde tekrar kullanılabilir;
 * benzersizlik artık tarih de dahil olarak sağlanır.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['direction', 'fatura_cinsi', 'fatura_no']);
            $table->unique(['direction', 'fatura_cinsi', 'fatura_no', 'tarih']);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['direction', 'fatura_cinsi', 'fatura_no', 'tarih']);
            $table->unique(['direction', 'fatura_cinsi', 'fatura_no']);
        });
    }
};
