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
        Schema::create('stok_penyesuaians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_id')->constrained('produks')->onDelete('cascade');
            $table->integer('stok_sistem'); // jumlah berdasarkan sistem
            $table->integer('stok_fisik'); // hasil hitung fisik
            $table->integer('selisih'); // stok_fisik - stok_sistem (boleh negatif)
            $table->string('keterangan')->nullable(); // contoh: "hasil stok opname", "penyesuaian karena pembulatan"
            $table->date('tanggal_penyesuaian')->default(now());
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // opsional
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stok_penyesuaians');
    }
};
