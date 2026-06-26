<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Tambah kolom workflow ke nota_pembelians ──────────────────────
        Schema::table('nota_pembelians', function (Blueprint $table) {
            $table->string('status', 20)->default('selesai')
                ->after('keterangan')
                ->comment('order | proses | selesai');

            $table->boolean('is_flash')->default(false)
                ->after('status')
                ->comment('Jika true: input langsung selesai tanpa melewati tahap order/proses');

            $table->timestamp('tanggal_order')->nullable()->after('is_flash');
            $table->timestamp('tanggal_proses')->nullable()->after('tanggal_order');
            $table->timestamp('tanggal_selesai')->nullable()->after('tanggal_proses');
        });

        // ── 2. Tambah kolom order/terima per item ke stok_masuks ─────────────
        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->integer('jumlah_order')->nullable()
                ->after('jumlah')
                ->comment('Jumlah yang dipesan/diorder');

            $table->integer('jumlah_diterima')->nullable()
                ->after('jumlah_order')
                ->comment('Jumlah aktual yang diterima (fix saat selesai)');

            $table->integer('selisih')->nullable()
                ->after('jumlah_diterima')
                ->comment('jumlah_diterima - jumlah_order (negatif = kurang, positif = lebih)');

            $table->text('catatan_selisih')->nullable()
                ->after('selisih')
                ->comment('Alasan selisih antara order dan terima');
        });

        // ── 3. Tabel log history workflow nota pembelian ─────────────────────
        Schema::create('nota_pembelian_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nota_pembelian_id')
                ->constrained('nota_pembelians')
                ->cascadeOnDelete();
            $table->string('status_dari', 20)->nullable();
            $table->string('status_ke', 20)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_pembelian_logs');

        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->dropColumn(['jumlah_order', 'jumlah_diterima', 'selisih', 'catatan_selisih']);
        });

        Schema::table('nota_pembelians', function (Blueprint $table) {
            $table->dropColumn(['status', 'is_flash', 'tanggal_order', 'tanggal_proses', 'tanggal_selesai']);
        });
    }
};
