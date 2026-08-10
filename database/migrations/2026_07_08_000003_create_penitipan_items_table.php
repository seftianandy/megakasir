<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penitipan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penitipan_id')->constrained('penitipans')->cascadeOnDelete();
            // Produk toko-facing yang dibuat otomatis agar muncul di kasir
            $table->foreignId('produk_id')->nullable()->constrained('produks')->nullOnDelete();

            $table->string('nama_produk');
            $table->decimal('harga_jual', 15, 2);
            $table->decimal('keuntungan_toko', 15, 2);
            $table->decimal('hak_penjual', 15, 2);

            $table->integer('jumlah_titip');
            $table->integer('jumlah_terjual')->default(0);
            $table->integer('jumlah_dikembalikan')->default(0);

            $table->timestamps();

            $table->index('penitipan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penitipan_items');
    }
};
