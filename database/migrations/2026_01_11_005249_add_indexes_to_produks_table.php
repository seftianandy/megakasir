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
        Schema::table('produks', function (Blueprint $table) {
            $table->index('nama_produk');
            $table->index('kode_produk');
            $table->index('barcode');
            $table->index('kategori_produk_id');
            $table->index('satuan_produk_id');
            $table->index('supplier_id');
            $table->index('stok');
            $table->index('stok_minimal');
            $table->index('is_active');
            $table->index('is_discounted');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->dropIndex(['nama_produk']);
            $table->dropIndex(['kode_produk']);
            $table->dropIndex(['barcode']);
            $table->dropIndex(['kategori_produk_id']);
            $table->dropIndex(['satuan_produk_id']);
            $table->dropIndex(['supplier_id']);
            $table->dropIndex(['stok']);
            $table->dropIndex(['stok_minimal']);
            $table->dropIndex(['is_active']);
            $table->dropIndex(['is_discounted']);
        });
    }
};
