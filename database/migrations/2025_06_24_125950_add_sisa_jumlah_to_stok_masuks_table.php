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
        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->integer('sisa_jumlah')->nullable()->after('jumlah');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->dropColumn('sisa_jumlah');
        });
    }
};
