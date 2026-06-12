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
        Schema::table('detail_transaksis', function (Blueprint $table) {
            // Snapshot Produk (untuk histori)
            $table->string('nama_produk')->nullable()->after('produk_id');
            $table->string('kode_produk')->nullable()->after('nama_produk');
            $table->string('barcode')->nullable()->after('kode_produk');

            // Satuan & Tipe
            $table->foreignId('satuan_id')
                ->nullable()
                ->after('barcode')
                ->constrained('satuan_produks')
                ->cascadeOnDelete();
            $table->string('nama_satuan')->nullable()->after('satuan_id');
            $table->enum('tipe_satuan', ['standar', 'paket', 'eceran'])
                ->default('standar')
                ->after('nama_satuan');
            $table->integer('qty_real')->nullable()->after('jumlah'); // Qty sebenarnya untuk stok

            // Diskon Kuantitas
            $table->foreignId('diskon_kuantitas_id')
                ->nullable()
                ->after('tipe_satuan')
                ->constrained('diskon_kuantitas')
                ->nullOnDelete();
            $table->decimal('nilai_diskon_per_item', 15, 2)->default(0)->after('harga_satuan');
            $table->decimal('subtotal', 15, 2)->nullable()->after('nilai_diskon_per_item');
            $table->decimal('total_diskon', 15, 2)->default(0)->after('subtotal');
            $table->decimal('total_akhir', 15, 2)->nullable()->after('total_diskon');

            // HPP & Laba (dari FIFO)
            $table->decimal('harga_beli_avg', 15, 2)->default(0)->after('total_akhir');
            $table->decimal('total_hpp', 15, 2)->default(0)->after('harga_beli_avg');
            $table->decimal('laba_kotor', 15, 2)->default(0)->after('total_hpp');
            $table->decimal('margin_persen', 5, 2)->default(0)->after('laba_kotor');

            // Index untuk performance
            $table->index(['transaksi_id', 'produk_id']);
            $table->index('tipe_satuan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('detail_transaksis', function (Blueprint $table) {
            // Drop foreign keys
            $table->dropForeign(['satuan_id']);
            $table->dropForeign(['diskon_kuantitas_id']);

            // Drop indexes
            $table->dropIndex(['transaksi_id', 'produk_id']);
            $table->dropIndex(['tipe_satuan']);

            // Drop columns
            $table->dropColumn([
                'nama_produk',
                'kode_produk',
                'barcode',
                'satuan_id',
                'nama_satuan',
                'tipe_satuan',
                'qty_real',
                'diskon_kuantitas_id',
                'nilai_diskon_per_item',
                'subtotal',
                'total_diskon',
                'total_akhir',
                'harga_beli_avg',
                'total_hpp',
                'laba_kotor',
                'margin_persen',
            ]);
        });
    }
};
