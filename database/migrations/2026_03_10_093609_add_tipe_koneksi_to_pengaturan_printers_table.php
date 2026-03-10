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
        Schema::table('pengaturan_printers', function (Blueprint $table) {
            $table->string('tipe_koneksi')->default('local')->after('nama_printer');
            // local = printer USB/kabel (via server)
            // bluetooth = printer Bluetooth (via browser Web Bluetooth API)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengaturan_printers', function (Blueprint $table) {
            $table->dropColumn('tipe_koneksi');
        });
    }
};
