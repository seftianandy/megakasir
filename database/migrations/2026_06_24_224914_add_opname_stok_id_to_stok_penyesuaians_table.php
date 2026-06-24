<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stok_penyesuaians', function (Blueprint $table) {
            $table->foreignId('opname_stok_id')->nullable()->after('produk_id')->constrained('opname_stoks')->nullOnDelete();
        });

        // Backfill: setiap baris lama (sebelum konsep header/batch ada) dibungkus
        // jadi 1 header opname tersendiri, supaya tidak ada data "yatim" di UI baru.
        $lamaRows = DB::table('stok_penyesuaians')->whereNull('opname_stok_id')->orderBy('id')->get();

        $seq = 0;
        foreach ($lamaRows as $row) {
            $seq++;
            $prefix = 'OPN-' . now()->format('Ym') . '-MIG';
            $nomorOpname = $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);

            $headerId = DB::table('opname_stoks')->insertGetId([
                'nomor_opname'      => $nomorOpname,
                'is_auto_generated' => true,
                'deskripsi'         => 'Migrasi data lama',
                'tanggal_opname'    => $row->tanggal_penyesuaian,
                'user_id'           => $row->user_id,
                'created_at'        => $row->created_at,
                'updated_at'        => $row->updated_at,
            ]);

            DB::table('stok_penyesuaians')->where('id', $row->id)->update([
                'opname_stok_id' => $headerId,
            ]);
        }

        // Setelah backfill, semua baris pasti punya header — kunci jadi NOT NULL
        // untuk record baru ke depannya.
        DB::statement('ALTER TABLE stok_penyesuaians ALTER COLUMN opname_stok_id SET NOT NULL');
    }

    public function down(): void
    {
        Schema::table('stok_penyesuaians', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opname_stok_id');
        });
    }
};
