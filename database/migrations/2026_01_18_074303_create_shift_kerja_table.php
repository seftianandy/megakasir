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
        Schema::create('shift_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('nama_shift', 100); // 'Pagi', 'Siang', 'Malam'
            $table->time('jam_mulai')->nullable(); // '08:00:00'
            $table->time('jam_selesai')->nullable(); // '16:00:00'
            $table->boolean('is_active')->default(true);
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Insert default shifts
        DB::table('shift_kerja')->insert([
            [
                'nama_shift' => 'Full Day',
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '17:00:00',
                'is_active' => true,
                'keterangan' => 'Shift penuh untuk toko tanpa pembagian shift',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama_shift' => 'Pagi',
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '14:00:00',
                'is_active' => true,
                'keterangan' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama_shift' => 'Siang',
                'jam_mulai' => '14:00:00',
                'jam_selesai' => '20:00:00',
                'is_active' => true,
                'keterangan' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama_shift' => 'Malam',
                'jam_mulai' => '20:00:00',
                'jam_selesai' => '02:00:00',
                'is_active' => false,
                'keterangan' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shift_kerja');
    }
};
