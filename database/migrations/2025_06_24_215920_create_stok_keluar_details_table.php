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
        Schema::create('stok_keluar_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stok_keluar_id')->constrained()->onDelete('cascade');
            $table->foreignId('stok_masuk_id')->constrained()->onDelete('cascade');
            $table->integer('jumlah');
            $table->decimal('harga_beli', 12, 2)->nullable(); // redundansi harga beli
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stok_keluar_details');
    }
};
