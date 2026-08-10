<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penitipans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjual_id')->constrained('penjuals')->cascadeOnDelete();
            $table->string('kode')->nullable();
            $table->date('tanggal_titip');
            $table->enum('status', ['draft', 'berjalan', 'selesai'])->default('draft');
            $table->date('tanggal_selesai')->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('tanggal_titip');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penitipans');
    }
};
