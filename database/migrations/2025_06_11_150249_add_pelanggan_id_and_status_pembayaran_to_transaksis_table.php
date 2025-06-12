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
        Schema::table('transaksis', function (Blueprint $table) {
            $table->foreignId('pelanggan_id')
                ->nullable()
                ->after('user_id')
                ->constrained('pelanggans')
                ->onDelete('set null');

            $table->enum('status_pembayaran', ['lunas', 'kasbon', 'sebagian'])
                ->nullable()
                ->default('lunas')
                ->after('total_bayar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropForeign(['pelanggan_id']);
            $table->dropColumn('pelanggan_id');
            $table->dropColumn('status_pembayaran');
        });
    }
};
