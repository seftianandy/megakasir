<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

return new class extends Migration
{
    public function up(): void
    {
        $now = Carbon::now();

        DB::table('kasir_themes')->update([
            'is_active' => false,
            'updated_at' => $now,
        ]);

        DB::table('kasir_themes')->updateOrInsert(
            ['slug' => 'default'],
            [
                'nama_tema' => 'Default',
                'deskripsi' => 'Tampilan kasir bawaan yang sudah digunakan saat ini.',
                'preview_image' => 'images/default-theme-kasir.png',
                'sort_order' => 0,
                'is_active' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('kasir_themes')->updateOrInsert(
            ['slug' => 'kasir-v2'],
            [
                'nama_tema' => 'Kasir V2',
                'deskripsi' => 'Tampilan kasir modern dengan navigasi tab.',
                'preview_image' => 'images/default-theme-kasir.png',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('kasir_themes')->whereIn('slug', ['kosongan', 'default1'])->delete();

        $activeThemeId = DB::table('kasir_themes')->where('slug', 'kasir-v2')->value('id');

        if ($activeThemeId) {
            DB::table('pengaturan_tokos')->update([
                'kasir_theme_id' => $activeThemeId,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Tidak membalik status tema karena ini hanya sinkronisasi data sistem.
    }
};
