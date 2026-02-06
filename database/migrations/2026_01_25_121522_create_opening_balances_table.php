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
        Schema::create('opening_balances', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_cutoff')->unique();
            $table->decimal('modal_awal', 20, 2)->default(0);
            $table->decimal('kas_awal', 20, 2)->default(0);
            $table->decimal('piutang_awal', 20, 2)->default(0);
            $table->decimal('persediaan_awal', 20, 2)->default(0);
            $table->decimal('utang_awal', 20, 2)->default(0);
            $table->decimal('laba_ditahan_awal', 20, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opening_balances');
    }
};
