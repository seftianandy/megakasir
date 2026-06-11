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
        Schema::table('produks', function (Blueprint $table) {
            // Hapus index sebelum drop kolom (SQLite requires this)
            $table->dropIndex(['is_discounted']);

            // Hapus field lama yang tidak terpakai
            $table->dropColumn(['is_discounted', 'diskon']);

            // Tambah field baru untuk fitur diskon
            $table->boolean('allow_kode_diskon')->default(true)->after('barcode');
            $table->boolean('has_diskon_kuantitas')->default(false)->after('allow_kode_diskon');
            $table->boolean('has_harga_eceran')->default(false)->after('has_diskon_kuantitas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->dropColumn(['allow_kode_diskon', 'has_diskon_kuantitas', 'has_harga_eceran']);

            // Kembalikan field lama
            $table->boolean('is_discounted')->default(false);
            $table->decimal('diskon', 10, 2)->default(0.00);
        });
    }
};
