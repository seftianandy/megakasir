<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Buat tabel kategori pengeluaran
        if (!Schema::hasTable('kategori_pengeluarans')) {
            Schema::create('kategori_pengeluarans', function (Blueprint $table) {
                $table->id();
                $table->string('nama_kategori');
                $table->text('deskripsi')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Update tabel pengeluaran yang sudah ada
        Schema::table('pengeluarans', function (Blueprint $table) {
            // Tambah kolom baru (jika belum ada)
            if (!Schema::hasColumn('pengeluarans', 'kategori_pengeluaran_id')) {
                $table->foreignId('kategori_pengeluaran_id')->nullable()->after('id')->constrained('kategori_pengeluarans')->nullOnDelete();
            }

            if (!Schema::hasColumn('pengeluarans', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('kategori_pengeluaran_id')->constrained('users')->nullOnDelete();
            }

            if (!Schema::hasColumn('pengeluarans', 'bukti_pengeluaran')) {
                $table->string('bukti_pengeluaran')->nullable()->after('deskripsi');
            }

            // Rename kolom lama ke format baru (untuk konsistensi)
            // Tapi tetap support yang lama untuk backward compatibility
            if (!Schema::hasColumn('pengeluarans', 'tanggal')) {
                $table->date('tanggal')->nullable()->after('user_id');
            }

            if (!Schema::hasColumn('pengeluarans', 'jumlah')) {
                $table->decimal('jumlah', 15, 2)->nullable()->after('tanggal');
            }

            if (!Schema::hasColumn('pengeluarans', 'keterangan')) {
                $table->text('keterangan')->nullable()->after('jumlah');
            }
        });

        // Migrate data lama ke format baru
        DB::statement("UPDATE pengeluarans SET tanggal = tanggal_pengeluaran WHERE tanggal IS NULL AND tanggal_pengeluaran IS NOT NULL");
        DB::statement("UPDATE pengeluarans SET jumlah = jumlah_pengeluaran WHERE jumlah IS NULL AND jumlah_pengeluaran IS NOT NULL");
        DB::statement("UPDATE pengeluarans SET keterangan = CONCAT(nama_pengeluaran, ' - ', COALESCE(deskripsi, '')) WHERE keterangan IS NULL");

        // Tambah kolom modal_awal di pengaturan_tokos jika belum ada
        if (Schema::hasTable('pengaturan_tokos') && !Schema::hasColumn('pengaturan_tokos', 'modal_awal')) {
            Schema::table('pengaturan_tokos', function (Blueprint $table) {
                $table->decimal('modal_awal', 15, 2)->default(0)->after('telepon');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengeluarans', function (Blueprint $table) {
            if (Schema::hasColumn('pengeluarans', 'kategori_pengeluaran_id')) {
                $table->dropForeign(['kategori_pengeluaran_id']);
                $table->dropColumn('kategori_pengeluaran_id');
            }

            if (Schema::hasColumn('pengeluarans', 'user_id')) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            }

            if (Schema::hasColumn('pengeluarans', 'bukti_pengeluaran')) {
                $table->dropColumn('bukti_pengeluaran');
            }

            if (Schema::hasColumn('pengeluarans', 'tanggal')) {
                $table->dropColumn('tanggal');
            }

            if (Schema::hasColumn('pengeluarans', 'jumlah')) {
                $table->dropColumn('jumlah');
            }

            if (Schema::hasColumn('pengeluarans', 'keterangan')) {
                $table->dropColumn('keterangan');
            }
        });

        Schema::dropIfExists('kategori_pengeluarans');

        if (Schema::hasTable('pengaturan_tokos') && Schema::hasColumn('pengaturan_tokos', 'modal_awal')) {
            Schema::table('pengaturan_tokos', function (Blueprint $table) {
                $table->dropColumn('modal_awal');
            });
        }
    }
};
