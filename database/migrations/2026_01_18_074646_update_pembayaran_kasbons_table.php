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
        Schema::table('pembayaran_kasbons', function (Blueprint $table) {
            // Ganti metode_pembayaran dari string ke FK
            // Backup dulu jika ada data
            if (Schema::hasColumn('pembayaran_kasbons', 'metode_pembayaran')) {
                $table->renameColumn('metode_pembayaran', 'metode_pembayaran_old');
            }

            $table->foreignId('metode_pembayaran_id')
                ->nullable()
                ->after('jumlah_bayar')
                ->constrained('metode_pembayarans')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->after('metode_pembayaran_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('shift_id')
                ->nullable()
                ->after('user_id')
                ->constrained('shift_kerja')
                ->nullOnDelete();

            $table->enum('status', ['lunas', 'sebagian'])
                ->default('sebagian')
                ->after('shift_id');

            // Index
            $table->index(['transaksi_id', 'status']);
            $table->index('tanggal_bayar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pembayaran_kasbons', function (Blueprint $table) {
            // Drop foreign keys
            $table->dropForeign(['metode_pembayaran_id']);
            $table->dropForeign(['user_id']);
            $table->dropForeign(['shift_id']);

            // Drop indexes
            $table->dropIndex(['transaksi_id', 'status']);
            $table->dropIndex(['tanggal_bayar']);

            // Drop columns
            $table->dropColumn([
                'metode_pembayaran_id',
                'user_id',
                'shift_id',
                'status',
            ]);

            // Kembalikan metode_pembayaran_old ke metode_pembayaran
            if (Schema::hasColumn('pembayaran_kasbons', 'metode_pembayaran_old')) {
                $table->renameColumn('metode_pembayaran_old', 'metode_pembayaran');
            }
        });
    }
};
