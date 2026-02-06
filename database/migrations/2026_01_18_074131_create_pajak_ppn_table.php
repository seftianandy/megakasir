<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pajak_ppn', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique(); // 'PPN 11%'
            $table->decimal('persen', 5, 2); // 11.00
            $table->boolean('is_active')->default(true);
            $table->text('keterangan')->nullable();
            $table->date('tanggal_berlaku')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Insert default PPN 11%
        DB::table('pajak_ppn')->insert([
            'nama' => 'PPN 11%',
            'persen' => 11.00,
            'is_active' => true,
            'keterangan' => 'Pajak Pertambahan Nilai standar',
            'tanggal_berlaku' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pajak_ppn');
    }
};
