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
        // Tabel untuk kode diskon
        Schema::create('kode_diskon', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama_diskon');
            $table->enum('tipe_diskon', ['persen', 'nominal']); // persen atau nominal
            $table->decimal('nilai_diskon', 15, 2); // nilai diskon (misal: 10 untuk 10% atau 5000 untuk Rp 5.000)
            $table->decimal('minimal_pembelian', 15, 2)->nullable(); // minimal pembelian untuk mendapat diskon
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_berakhir')->nullable();
            $table->integer('maksimal_penggunaan')->nullable(); // berapa kali kode bisa digunakan
            $table->integer('jumlah_terpakai')->default(0); // sudah dipakai berapa kali
            $table->boolean('is_active')->default(true);
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Tabel untuk diskon kuantitas (beli 2 dapat diskon, dll)
        Schema::create('diskon_kuantitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_id')->constrained('produks')->cascadeOnDelete();
            $table->integer('minimal_qty'); // minimal pembelian
            $table->integer('maksimal_qty')->nullable(); // maksimal pembelian (null = unlimited)
            $table->enum('tipe_diskon', ['persen', 'nominal']); // persen atau nominal
            $table->decimal('nilai_diskon', 15, 2); // nilai diskon
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Index untuk performa
            $table->index(['produk_id', 'is_active']);
        });

        // Tabel untuk harga eceran
        Schema::create('harga_eceran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_id')->constrained('produks')->cascadeOnDelete();
            $table->foreignId('satuan_paket_id')->constrained('satuan_produks'); // satuan paket (misal: Pack, Box, Lusin)
            $table->foreignId('satuan_eceran_id')->constrained('satuan_produks'); // satuan eceran (misal: Pcs, Unit)
            $table->integer('jumlah_per_paket'); // berapa pcs per paket
            $table->decimal('harga_paket', 15, 2); // harga untuk 1 paket
            $table->decimal('harga_per_eceran', 15, 2); // harga per pcs jika beli eceran
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Index untuk performa
            $table->index(['produk_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('harga_eceran');
        Schema::dropIfExists('diskon_kuantitas');
        Schema::dropIfExists('kode_diskon');
    }
};
