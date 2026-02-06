<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Update detail_transaksis
        Schema::table('detail_transaksis', function (Blueprint $table) {
            // Qty dalam satuan terkecil (untuk FIFO)
            if (!Schema::hasColumn('detail_transaksis', 'qty_terkecil')) {
                $table->integer('qty_terkecil')->default(0)->after('qty_real')
                    ->comment('Qty dalam satuan terkecil untuk FIFO');
            }
        });

        // Update detail_transaksi_fifos
        Schema::table('detail_transaksi_fifos', function (Blueprint $table) {
            // Qty dalam satuan terkecil yang diambil dari batch
            if (!Schema::hasColumn('detail_transaksi_fifos', 'qty_terkecil')) {
                $table->integer('qty_terkecil')->default(0)->after('jumlah')
                    ->comment('Qty dalam satuan terkecil yang diambil dari batch FIFO');
            }

            // Total HPP dari batch ini
            if (!Schema::hasColumn('detail_transaksi_fifos', 'total_hpp')) {
                $table->decimal('total_hpp', 15, 2)->default(0)->after('harga_beli')
                    ->comment('Total HPP = qty_terkecil × harga_beli');
            }
        });
    }

    public function down(): void
    {
        Schema::table('detail_transaksis', function (Blueprint $table) {
            $table->dropColumn('qty_terkecil');
        });

        Schema::table('detail_transaksi_fifos', function (Blueprint $table) {
            $table->dropColumn(['qty_terkecil', 'total_hpp']);
        });
    }
};
