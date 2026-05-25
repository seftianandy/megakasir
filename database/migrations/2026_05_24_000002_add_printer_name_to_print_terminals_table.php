<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_terminals', function (Blueprint $table) {
            if (! Schema::hasColumn('print_terminals', 'printer_name')) {
                $table->string('printer_name')->nullable()->after('agent_key');
            }
        });
    }

    public function down(): void
    {
        Schema::table('print_terminals', function (Blueprint $table) {
            if (Schema::hasColumn('print_terminals', 'printer_name')) {
                $table->dropColumn('printer_name');
            }
        });
    }
};
