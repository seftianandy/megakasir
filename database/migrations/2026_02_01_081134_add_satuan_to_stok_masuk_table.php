<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stok_masuks', function (Blueprint $table) {
            // Satuan yang diinput saat stok masuk
            if (!Schema::hasColumn('stok_masuks', 'satuan_id')) {
                $table->foreignId('satuan_id')->nullable()->after('jumlah')
                    ->constrained('satuan_produks')->nullOnDelete();
            }

            // Jumlah dalam satuan terkecil (untuk FIFO)
            if (!Schema::hasColumn('stok_masuks', 'jumlah_terkecil')) {
                $table->integer('jumlah_terkecil')->default(0)->after('satuan_id')
                    ->comment('Jumlah dalam satuan terkecil (eceran)');
            }

            // Sisa dalam satuan terkecil (untuk FIFO)
            if (!Schema::hasColumn('stok_masuks', 'sisa_terkecil')) {
                $table->integer('sisa_terkecil')->default(0)->after('jumlah_terkecil')
                    ->comment('Sisa dalam satuan terkecil (eceran)');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->dropForeign(['satuan_id']);
            $table->dropColumn(['satuan_id', 'jumlah_terkecil', 'sisa_terkecil']);
        });
    }
};
