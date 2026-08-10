<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Akun;

class AkunSeeder extends Seeder
{
    public function run(): void
    {
        $akuns = [
            // ===== ASET =====
            ['kode' => '101', 'nama' => 'Kas', 'tipe' => 'aset'],
            ['kode' => '102', 'nama' => 'Piutang Dagang', 'tipe' => 'aset'],
            ['kode' => '103', 'nama' => 'Persediaan Barang', 'tipe' => 'aset'],

            // ===== KEWAJIBAN =====
            ['kode' => '201', 'nama' => 'Utang Dagang', 'tipe' => 'kewajiban'],
            ['kode' => '202', 'nama' => 'Utang Titipan', 'tipe' => 'kewajiban'],

            // ===== MODAL =====
            ['kode' => '301', 'nama' => 'Modal Pemilik', 'tipe' => 'modal'],
            ['kode' => '302', 'nama' => 'Laba Ditahan', 'tipe' => 'modal'],
            ['kode' => '303', 'nama' => 'Ikhtisar Laba Rugi', 'tipe' => 'modal'],

            // ===== PENDAPATAN =====
            ['kode' => '401', 'nama' => 'Penjualan', 'tipe' => 'pendapatan'],
            ['kode' => '402', 'nama' => 'Pendapatan Lain-lain', 'tipe' => 'pendapatan'],

            // ===== BEBAN =====
            ['kode' => '501', 'nama' => 'Beban Operasional', 'tipe' => 'beban'],
            ['kode' => '502', 'nama' => 'Harga Pokok Penjualan', 'tipe' => 'beban'],
        ];

        foreach ($akuns as $akun) {
            Akun::firstOrCreate(
                ['kode' => $akun['kode']],
                $akun
            );
        }
    }
}
