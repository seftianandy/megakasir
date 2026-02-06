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
        Schema::table('produk_harga_histories', function (Blueprint $table) {
            // Tambah kolom untuk membedakan jenis penjualan (reguler/eceran)
            $table->string('jenis_penjualan')->default('reguler')->after('tipe')
                ->comment('reguler, eceran_paket, eceran_satuan');

            // Tambah kolom untuk menyimpan nama satuan (opsional, untuk informasi saja)
            $table->string('nama_satuan')->nullable()->after('jenis_penjualan')
                ->comment('Nama satuan saat perubahan terjadi (misal: Pack, Box, Pcs, dll)');

            // Tambah kolom untuk reference ke harga_eceran_id (jika perubahan dari harga eceran)
            $table->unsignedBigInteger('harga_eceran_id')->nullable()->after('produk_id');

            // Foreign key (optional, bisa di-comment jika tidak ingin strict)
            $table->foreign('harga_eceran_id')
                ->references('id')
                ->on('harga_eceran')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('produk_harga_histories', function (Blueprint $table) {
            $table->dropForeign(['harga_eceran_id']);
            $table->dropColumn(['jenis_penjualan', 'nama_satuan', 'harga_eceran_id']);
        });
    }
};
