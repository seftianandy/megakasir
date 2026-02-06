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
        Schema::table('diskon_kuantitas', function (Blueprint $table) {
            // Tambah field satuan_id
            $table->foreignId('satuan_id')
                ->after('produk_id')
                ->nullable() // nullable dulu untuk data lama
                ->constrained('satuan_produks')
                ->nullOnDelete();

            // Tambah index untuk performa
            $table->index(['produk_id', 'satuan_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('diskon_kuantitas', function (Blueprint $table) {
            $table->dropForeign(['satuan_id']);
            $table->dropIndex(['produk_id', 'satuan_id', 'is_active']);
            $table->dropColumn('satuan_id');
        });
    }
};
