<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            // Total omzet baris barang titipan dalam transaksi ini (bagian penjual +
            // keuntungan toko). Dipakai untuk memisahkan porsi toko di jurnal & laporan.
            $table->decimal('total_titipan', 15, 2)->default(0)->after('grand_total');
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropColumn('total_titipan');
        });
    }
};
