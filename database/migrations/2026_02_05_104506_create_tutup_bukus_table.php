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
        Schema::create('tutup_bukus', function (Blueprint $table) {
            $table->id();
            $table->string('periode'); // contoh: 2026-01 (Januari 2026)
            $table->date('tanggal_awal');
            $table->date('tanggal_akhir');

            // Ringkasan Keuangan
            $table->decimal('total_penjualan', 15, 2)->default(0);
            $table->decimal('total_hpp', 15, 2)->default(0);
            $table->decimal('total_beban_operasional', 15, 2)->default(0);
            $table->decimal('total_beban_lainnya', 15, 2)->default(0);
            $table->decimal('total_pendapatan_lain', 15, 2)->default(0);
            $table->decimal('laba_kotor', 15, 2)->default(0);
            $table->decimal('laba_bersih', 15, 2)->default(0);

            // Referensi
            $table->foreignId('jurnal_umum_id')->nullable()->constrained('jurnal_umums')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Status
            $table->enum('status', ['draft', 'final'])->default('final');
            $table->text('catatan')->nullable();

            $table->timestamps();

            // Indexes
            $table->unique('periode');
            $table->index(['tanggal_awal', 'tanggal_akhir']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tutup_bukus');
    }
};
