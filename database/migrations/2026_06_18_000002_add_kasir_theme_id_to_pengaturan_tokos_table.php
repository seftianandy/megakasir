<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_tokos', function (Blueprint $table) {
            if (! Schema::hasColumn('pengaturan_tokos', 'kasir_theme_id')) {
                $table->foreignId('kasir_theme_id')
                    ->nullable()
                    ->after('gunakan_opsi_pilihan_produk')
                    ->constrained('kasir_themes')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_tokos', function (Blueprint $table) {
            if (Schema::hasColumn('pengaturan_tokos', 'kasir_theme_id')) {
                $table->dropConstrainedForeignId('kasir_theme_id');
            }
        });
    }
};
