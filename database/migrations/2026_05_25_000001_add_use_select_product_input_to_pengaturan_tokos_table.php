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
        Schema::table('pengaturan_tokos', function (Blueprint $table) {
            if (! Schema::hasColumn('pengaturan_tokos', 'gunakan_opsi_pilihan_produk')) {
                $table->boolean('gunakan_opsi_pilihan_produk')
                    ->default(true)
                    ->after('logo');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengaturan_tokos', function (Blueprint $table) {
            if (Schema::hasColumn('pengaturan_tokos', 'gunakan_opsi_pilihan_produk')) {
                $table->dropColumn('gunakan_opsi_pilihan_produk');
            }
        });
    }
};
