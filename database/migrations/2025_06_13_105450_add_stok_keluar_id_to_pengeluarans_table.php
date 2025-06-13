<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pengeluarans', function (Blueprint $table) {
            $table->foreignId('stok_keluar_id')
                ->nullable()
                ->after('stok_masuk_id')
                ->constrained('stok_keluars') // sesuaikan dengan nama tabel stok keluar
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengeluarans', function (Blueprint $table) {
            $table->dropForeign(['stok_keluar_id']);
            $table->dropColumn('stok_keluar_id');
        });
    }
};
