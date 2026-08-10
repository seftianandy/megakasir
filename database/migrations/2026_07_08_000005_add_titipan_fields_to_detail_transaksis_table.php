<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_transaksis', function (Blueprint $table) {
            $table->boolean('is_titipan')->default(false)->after('produk_id');
            $table->foreignId('penitipan_item_id')->nullable()->after('is_titipan')
                ->constrained('penitipan_items')->nullOnDelete();
            // Total per baris (sudah dikali qty)
            $table->decimal('keuntungan_toko', 15, 2)->default(0);
            $table->decimal('hak_penjual', 15, 2)->default(0);

            $table->index('is_titipan');
        });
    }

    public function down(): void
    {
        Schema::table('detail_transaksis', function (Blueprint $table) {
            $table->dropForeign(['penitipan_item_id']);
            $table->dropColumn(['is_titipan', 'penitipan_item_id', 'keuntungan_toko', 'hak_penjual']);
        });
    }
};
