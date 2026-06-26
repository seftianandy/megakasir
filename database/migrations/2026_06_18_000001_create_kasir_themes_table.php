<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kasir_themes', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tema')->unique();
            $table->string('slug')->unique();
            $table->text('deskripsi')->nullable();
            $table->string('preview_image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kasir_themes');
    }
};
