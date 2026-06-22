<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {

        $this->call([
            UserSeeder::class,
            RolePermissionSeeder::class,
            KategoriProdukSeeder::class,
            SatuanProdukSeeder::class,
            KategoriProdukJasaSeeder::class,
            SatuanProdukJasaSeeder::class,
            PrinterSeeder::class,
            KasirThemeSeeder::class,
            PengaturanTokoSeeder::class,
            PelangganSeeder::class,
            AkunSeeder::class,
            // Tambahkan seeder lainnya sesuai kebutuhan
        ]);
    }
}
