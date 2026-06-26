<?php

namespace Database\Seeders;

use App\Models\KasirTheme;
use Illuminate\Database\Seeder;

class KasirThemeSeeder extends Seeder
{
    public function run(): void
    {
        $themes = [
            [
                'slug' => 'default',
                'nama_tema' => 'Default',
                'deskripsi' => 'Tampilan kasir bawaan yang sudah digunakan saat ini.',
                'preview_image' => 'images/theme/default-preview.png',
                'sort_order' => 0,
                'is_active' => false,
            ],
            [
                'slug' => 'kasir-v2',
                'nama_tema' => 'Kasir V2',
                'deskripsi' => 'Tampilan kasir modern dengan navigasi tab. Tampilan optimal pada layar desktop dan tidak untuk device HP.',
                'preview_image' => 'images/theme/kasir-v2-preview.png',
                'sort_order' => 1,
                'is_active' => true,
            ],
        ];

        foreach ($themes as $theme) {
            KasirTheme::updateOrCreate(
                ['slug' => $theme['slug']],
                $theme
            );
        }
    }
}
