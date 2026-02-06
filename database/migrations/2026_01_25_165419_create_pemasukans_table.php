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
        Schema::create('pemasukans', function (Blueprint $table) {
            $table->id();
            $table->enum('tipe_pemasukan', [
                'saldo_awal',
                'modal_tambahan',
                'bagi_hasil',
                'pinjaman',
                'investasi',
                'pendapatan_lain',
                'lainnya'
            ])->default('lainnya');
            $table->date('tanggal');
            $table->decimal('jumlah', 20, 2);
            $table->text('keterangan')->nullable();
            $table->string('bukti_pemasukan')->nullable(); // File upload
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_saldo_awal')->default(false); // Flag khusus untuk saldo awal
            $table->timestamps();
            $table->softDeletes(); // Soft delete untuk audit trail

            // Index untuk performa
            $table->index('tanggal');
            $table->index('tipe_pemasukan');
            $table->index('is_saldo_awal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemasukans');
    }
};
