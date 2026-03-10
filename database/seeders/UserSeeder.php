<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pastikan role sudah ada
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'kasir']);

        // Buat akun Admin
        $admin = User::updateOrCreate([
            'email' => 'admin@megakasir.com',
        ], [
            'name' => 'Admin Toko',
            'password' => bcrypt('Alhamdulillah@123'),
        ]);
        $admin->assignRole('admin');

        // Buat akun Kasir
        $kasir = User::updateOrCreate([
            'email' => 'kasir@megakasir.com',
        ], [
            'name' => 'Kasir Toko',
            'password' => bcrypt('Bismillah@123'),
        ]);
        $kasir->assignRole('kasir');
    }
}
