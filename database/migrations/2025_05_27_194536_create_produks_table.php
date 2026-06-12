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
        Schema::create('produks', function (Blueprint $table) {
            $table->id();
            $table->string('nama_produk')->unique();
            $table->foreignId('kategori_produk_id')
                ->constrained('kategori_produks')
                ->onDelete('cascade');
            $table->foreignId('satuan_produk_id')
                ->constrained('satuan_produks')
                ->onDelete('cascade');
            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->onDelete('cascade');
            $table->decimal('harga_beli', 15, 2);
            $table->decimal('harga_jual', 15, 2);
            $table->integer('stok')->default(0);
            $table->integer('stok_minimal')->default(0);
            $table->string('keterangan')->nullable();
            $table->string('gambar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_discounted')->default(false);
            $table->decimal('diskon', 10, 2)->default(0.00);
            $table->string('kode_produk')->unique()->nullable();
            $table->string('barcode')->unique()->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('produks');
    }
};
