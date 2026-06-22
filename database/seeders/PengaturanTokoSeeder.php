<?php

namespace Database\Seeders;

use App\Models\PengaturanToko;
use App\Models\KasirTheme;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PengaturanTokoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $activeThemeId = KasirTheme::where('is_active', true)->value('id')
            ?? KasirTheme::where('slug', 'kasir-v2')->value('id');

        PengaturanToko::create([
            'nama_toko' => 'Minimarket Contoh',
            'alamat' => 'Jl. Contoh No. 123, Kota Contoh',
            'telepon' => '081',
            'email' => '',
            'gunakan_opsi_pilihan_produk' => true,
            'kasir_theme_id' => $activeThemeId,
        ]);
    }
}
