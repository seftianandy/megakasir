<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nota_pembelians', function (Blueprint $table) {
            $table->id();
            $table->string('no_nota', 100)->unique()->comment('Nomor nota pembelian — auto-generated atau input manual');
            $table->boolean('is_auto_generated')->default(false)->comment('true jika nomor dibuat otomatis oleh sistem');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->date('tanggal_nota');
            $table->decimal('total_nilai', 18, 2)->default(0)->comment('Total nilai pembelian (sum dari semua item)');
            $table->text('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('tanggal_nota');
            $table->index('supplier_id');
        });

        // Tambahkan kolom nota_pembelian_id ke stok_masuks
        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->foreignId('nota_pembelian_id')
                ->nullable()
                ->after('id')
                ->constrained('nota_pembelians')
                ->nullOnDelete()
                ->comment('Relasi ke nota pembelian — null untuk data lama');
        });
    }

    public function down(): void
    {
        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->dropForeign(['nota_pembelian_id']);
            $table->dropColumn('nota_pembelian_id');
        });

        Schema::dropIfExists('nota_pembelians');
    }
};
