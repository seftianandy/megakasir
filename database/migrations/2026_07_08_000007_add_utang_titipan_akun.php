<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Akun kewajiban untuk menampung hak penjual (uang titipan yang belum
        // disetorkan kepada penitip). Dikredit saat barang titipan terjual dan
        // didebit saat penyelesaian/penyetoran ke penjual.
        $exists = DB::table('akuns')->where('kode', '202')->exists();

        if (! $exists) {
            DB::table('akuns')->insert([
                'kode' => '202',
                'nama' => 'Utang Titipan',
                'tipe' => 'kewajiban',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('akuns')->where('kode', '202')->delete();
    }
};
