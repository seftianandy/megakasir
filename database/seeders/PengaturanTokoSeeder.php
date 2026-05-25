<?php

namespace Database\Seeders;

use App\Models\PengaturanToko;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PengaturanTokoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        PengaturanToko::create([
            'nama_toko' => 'Minimarket Contoh',
            'alamat' => 'Jl. Contoh No. 123, Kota Contoh',
            'telepon' => '081',
            'email' => '',
            'gunakan_opsi_pilihan_produk' => true,
        ]);
    }
}
