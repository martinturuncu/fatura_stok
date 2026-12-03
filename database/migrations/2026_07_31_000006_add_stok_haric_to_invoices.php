<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Fason işçilik gibi altın içermeyen faturalar: gram bilgisi
            // görüntülenir ama stok/has hesaplarına katılmaz.
            $table->boolean('stok_haric')->default(false)->after('iptal');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('stok_haric');
        });
    }
};
