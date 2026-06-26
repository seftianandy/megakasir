<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Akun pendapatan lain-lain (di luar penjualan barang) untuk menampung
        // pemasukan tipe bagi_hasil / pendapatan_lain / lainnya.
        $exists = DB::table('akuns')->where('kode', '402')->exists();

        if (! $exists) {
            DB::table('akuns')->insert([
                'kode' => '402',
                'nama' => 'Pendapatan Lain-lain',
                'tipe' => 'pendapatan',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('akuns')->where('kode', '402')->delete();
    }
};
