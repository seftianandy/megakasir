<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->boolean('is_titipan')->default(false)->after('is_active');
            $table->foreignId('penitipan_item_id')->nullable()->after('is_titipan')
                ->constrained('penitipan_items')->nullOnDelete();

            $table->index('is_titipan');
        });
    }

    public function down(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->dropForeign(['penitipan_item_id']);
            $table->dropColumn(['is_titipan', 'penitipan_item_id']);
        });
    }
};
