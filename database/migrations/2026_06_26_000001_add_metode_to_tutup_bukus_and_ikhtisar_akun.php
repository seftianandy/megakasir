<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Metode jurnal penutup: 'perorangan' (tutup ke Modal Pemilik) atau
        // 'badan_usaha' (tutup ke Laba Ditahan). Default perorangan/UMKM.
        Schema::table('tutup_bukus', function (Blueprint $table) {
            $table->string('metode')->default('perorangan')->after('periode');
        });

        // Tambahkan akun perantara "Ikhtisar Laba Rugi" (Income Summary)
        // yang dipakai sebagai akun clearing pada proses tutup buku.
        $exists = DB::table('akuns')->where('kode', '303')->exists();

        if (! $exists) {
            DB::table('akuns')->insert([
                'kode' => '303',
                'nama' => 'Ikhtisar Laba Rugi',
                'tipe' => 'modal',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('tutup_bukus', function (Blueprint $table) {
            $table->dropColumn('metode');
        });

        DB::table('akuns')->where('kode', '303')->delete();
    }
};
