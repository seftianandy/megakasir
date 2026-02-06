<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tambah soft delete ke stok_penyesuaians jika belum ada
        if (!Schema::hasColumn('stok_penyesuaians', 'deleted_at')) {
            Schema::table('stok_penyesuaians', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        // Tambah stok_keluar_id ke stok_penyesuaians untuk referensi
        if (!Schema::hasColumn('stok_penyesuaians', 'stok_keluar_id')) {
            Schema::table('stok_penyesuaians', function (Blueprint $table) {
                $table->foreignId('stok_keluar_id')->nullable()->after('user_id')->constrained('stok_keluars')->nullOnDelete();
            });
        }

        // Tambah user_id ke stok_masuks jika belum ada
        if (Schema::hasTable('stok_masuks') && !Schema::hasColumn('stok_masuks', 'user_id')) {
            Schema::table('stok_masuks', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('keterangan')->constrained('users')->nullOnDelete();
            });
        }

        // Tambah stok_keluar_id ke pengeluarans jika belum ada (untuk tracking)
        if (Schema::hasTable('pengeluarans') && !Schema::hasColumn('pengeluarans', 'stok_keluar_id')) {
            Schema::table('pengeluarans', function (Blueprint $table) {
                $table->foreignId('stok_keluar_id')->nullable()->after('stok_masuk_id')->constrained('stok_keluars')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('stok_penyesuaians', 'stok_keluar_id')) {
            Schema::table('stok_penyesuaians', function (Blueprint $table) {
                $table->dropForeign(['stok_keluar_id']);
                $table->dropColumn('stok_keluar_id');
            });
        }

        if (Schema::hasColumn('stok_penyesuaians', 'deleted_at')) {
            Schema::table('stok_penyesuaians', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasTable('stok_masuks') && Schema::hasColumn('stok_masuks', 'user_id')) {
            Schema::table('stok_masuks', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            });
        }

        if (Schema::hasTable('pengeluarans') && Schema::hasColumn('pengeluarans', 'stok_keluar_id')) {
            Schema::table('pengeluarans', function (Blueprint $table) {
                $table->dropForeign(['stok_keluar_id']);
                $table->dropColumn('stok_keluar_id');
            });
        }
    }
};
