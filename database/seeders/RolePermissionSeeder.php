<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $kasir = Role::firstOrCreate(['name' => 'kasir']);

        // Definisikan permissions
        $permissions = [
            'manage_users',
            'manage_orders',
            'manage_products',
            'view_dashboard',
            'view_kasir_page',
            'create_orders',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Berikan permissions ke role yang sesuai
        $admin->givePermissionTo(['manage_users', 'manage_orders', 'manage_products', 'view_dashboard']);
        $kasir->givePermissionTo(['view_kasir_page', 'create_orders']);
    }
}
