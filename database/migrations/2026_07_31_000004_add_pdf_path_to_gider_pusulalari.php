<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gider_pusulalari', function (Blueprint $table) {
            $table->string('pdf_path')->nullable()->after('iptal');
        });
    }

    public function down(): void
    {
        Schema::table('gider_pusulalari', function (Blueprint $table) {
            $table->dropColumn('pdf_path');
        });
    }
};
