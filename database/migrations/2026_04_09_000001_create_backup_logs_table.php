<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_logs', function (Blueprint $table) {
            $table->id();
            $table->string('filename')->nullable();
            $table->string('file_path')->nullable();
            $table->bigInteger('file_size')->nullable()->comment('File size in bytes');
            $table->enum('status', ['pending', 'running', 'completed', 'failed'])->default('pending');
            $table->enum('type', ['backup', 'restore'])->default('backup');
            $table->integer('progress')->default(0)->comment('Progress percentage 0-100');
            $table->string('progress_message')->nullable();
            $table->text('notes')->nullable();
            $table->text('error_message')->nullable();
            $table->string('safety_backup_path')->nullable()->comment('Safety backup created before restore');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_logs');
    }
};
