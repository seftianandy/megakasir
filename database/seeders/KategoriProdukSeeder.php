<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\KategoriProduk;

class KategoriProdukSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kategoris = [
            ['nama_kategori' => 'Makanan'],
            ['nama_kategori' => 'Minuman'],
            ['nama_kategori' => 'Elektronik'],
            ['nama_kategori' => 'Alat Tulis'],
            ['nama_kategori' => 'Pakaian'],
            ['nama_kategori' => 'Kecantikan'],
            ['nama_kategori' => 'Olahraga'],
            ['nama_kategori' => 'Mainan'],
            ['nama_kategori' => 'Peralatan Rumah Tangga'],
            ['nama_kategori' => 'Buku'],
            ['nama_kategori' => 'Perlengkapan Bayi'],
            ['nama_kategori' => 'Aksesori'],
            ['nama_kategori' => 'Produk Kesehatan'],
            ['nama_kategori' => 'Produk Kebersihan'],
            ['nama_kategori' => 'Peralatan Dapur'],
            ['nama_kategori' => 'Peralatan Otomotif'],
            ['nama_kategori' => 'Perlengkapan Hewan Peliharaan'],
            ['nama_kategori' => 'Produk Digital'],
            ['nama_kategori' => 'Sembako'],
            ['nama_kategori' => 'Lainnya'],
        ];

        foreach ($kategoris as $kategori) {
            KategoriProduk::create($kategori);
        }
    }
}
