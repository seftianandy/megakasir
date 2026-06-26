<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stok_keluars', function (Blueprint $table) {
            $table->string('kategori_keluar', 50)->nullable()->after('produk_id');
        });
    }

    public function down(): void
    {
        Schema::table('stok_keluars', function (Blueprint $table) {
            $table->dropColumn('kategori_keluar');
        });
    }
};
