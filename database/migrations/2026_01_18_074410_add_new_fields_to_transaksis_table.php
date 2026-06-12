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
        Schema::table('transaksis', function (Blueprint $table) {
            // Rename field lama (opsional - bisa skip jika mau keep as is)
            // $table->renameColumn('diskon', 'diskon_persen');
            // $table->renameColumn('total_setelah_diskon', 'total_akhir');

            // Tambah field baru untuk fitur lengkap
            $table->foreignId('kode_diskon_id')
                ->nullable()
                ->after('pelanggan_id')
                ->constrained('kode_diskon')
                ->nullOnDelete();

            $table->decimal('subtotal', 15, 2)->nullable()->after('diskon');
            $table->decimal('total_diskon_produk', 15, 2)->default(0)->after('subtotal');
            $table->decimal('total_diskon_kode', 15, 2)->default(0)->after('total_diskon_produk');
            $table->decimal('total_diskon', 15, 2)->default(0)->after('total_diskon_kode');

            $table->foreignId('pajak_ppn_id')
                ->nullable()
                ->after('total_diskon')
                ->constrained('pajak_ppn')
                ->nullOnDelete();
            $table->decimal('nilai_pajak', 15, 2)->default(0)->after('pajak_ppn_id');

            $table->decimal('grand_total', 15, 2)->nullable()->after('nilai_pajak');
            $table->decimal('kembalian', 15, 2)->default(0)->after('total_bayar');
            $table->decimal('sisa_pembayaran', 15, 2)->default(0)->after('kembalian');

            $table->dateTime('tanggal_transaksi')->nullable()->after('nota_transaksi');

            $table->foreignId('shift_id')
                ->nullable()
                ->after('tanggal_transaksi')
                ->constrained('shift_kerja')
                ->nullOnDelete();

            // Update status_pembayaran jika belum ada
            if (!Schema::hasColumn('transaksis', 'status_pembayaran')) {
                $table->enum('status_pembayaran', ['lunas', 'kasbon', 'cicilan', 'dibatalkan'])
                    ->default('lunas')
                    ->after('metode_pembayaran_id');
            }

            // Index untuk performance
            $table->index('tanggal_transaksi');
            $table->index('status_pembayaran');
            $table->index(['tanggal_transaksi', 'status_pembayaran']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            // Drop foreign keys
            $table->dropForeign(['kode_diskon_id']);
            $table->dropForeign(['pajak_ppn_id']);
            $table->dropForeign(['shift_id']);

            // Drop indexes
            $table->dropIndex(['tanggal_transaksi']);
            $table->dropIndex(['status_pembayaran']);
            $table->dropIndex(['tanggal_transaksi', 'status_pembayaran']);

            // Drop columns
            $table->dropColumn([
                'kode_diskon_id',
                'subtotal',
                'total_diskon_produk',
                'total_diskon_kode',
                'total_diskon',
                'pajak_ppn_id',
                'nilai_pajak',
                'grand_total',
                'kembalian',
                'sisa_pembayaran',
                'tanggal_transaksi',
                'shift_id',
            ]);
        });
    }
};
