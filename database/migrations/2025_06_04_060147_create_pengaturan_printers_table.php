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
        Schema::create('pengaturan_printers', function (Blueprint $table) {
            $table->id();
            $table->string('nama_printer')->unique();
            $table->string('windows_print_connector')->nullable();
            $table->string('linux_print_connector')->nullable();
            $table->string('macos_print_connector')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan_printers');
    }
};
