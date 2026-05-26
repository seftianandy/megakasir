<?php

use App\Models\PengaturanToko;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_tokos', function (Blueprint $table) {
            if (! Schema::hasColumn('pengaturan_tokos', 'logo_print_ready')) {
                $table->string('logo_print_ready')->nullable()->after('logo');
            }
        });

        PengaturanToko::query()
            ->whereNotNull('logo')
            ->whereNull('logo_print_ready')
            ->get()
            ->each(function (PengaturanToko $toko): void {
                $toko->syncPrintReadyLogo();
            });
    }

    public function down(): void
    {
        Schema::table('pengaturan_tokos', function (Blueprint $table) {
            if (Schema::hasColumn('pengaturan_tokos', 'logo_print_ready')) {
                $table->dropColumn('logo_print_ready');
            }
        });
    }
};
