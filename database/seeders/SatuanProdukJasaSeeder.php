<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\SatuanProduk;

class SatuanProdukJasaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $satuanProduk = [
            ['nama_satuan' => 'Layanan'],
        ];

        foreach ($satuanProduk as $satuan) {
            SatuanProduk::create($satuan);
        }
    }
}
