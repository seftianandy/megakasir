<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\SatuanProduk;

class SatuanProdukSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $satuanProduk = [
            ['nama_satuan' => 'Pcs'],
            ['nama_satuan' => 'Kg'],
            ['nama_satuan' => 'Ltr'],
            ['nama_satuan' => 'Gr'],
            ['nama_satuan' => 'Ml'],
            ['nama_satuan' => 'Box'],
            ['nama_satuan' => 'Pack'],
            ['nama_satuan' => 'Dus'],
            ['nama_satuan' => 'Bungkus'],
            ['nama_satuan' => 'Set'],
        ];

        foreach ($satuanProduk as $satuan) {
            SatuanProduk::create($satuan);
        }
    }
}
