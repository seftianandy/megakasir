<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('print_terminals')) {
            return;
        }

        Schema::create('print_terminals', function (Blueprint $table) {
            $table->id();
            $table->string('terminal_id', 64)->unique();
            $table->string('nama_terminal');
            $table->string('agent_url')->nullable();
            $table->text('agent_key')->nullable();
            $table->string('printer_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_terminals');
    }
};
