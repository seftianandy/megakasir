<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class InstallPosApplication extends Command
{
    protected $signature = 'pos:install
        {--fresh : Drop all tables and re-run migrations}
        {--shield : Install Filament Shield}
        {--optimize : Optimize & cache application}';

    protected $description = 'Install & setup aplikasi POS MegaKasir';

    public function handle(): int
    {
        $this->info('🚀 Memulai instalasi MegaKasir...');

        // 1. Copy .env jika belum ada
        if (!File::exists(base_path('.env'))) {
            File::copy(base_path('.env.example'), base_path('.env'));
            $this->info('✅ File .env berhasil dibuat dari .env.example');
        } else {
            $this->warn('⚠️ File .env sudah ada, dilewati');
        }

        // 2. Generate APP KEY
        $this->callSilent('key:generate');
        $this->info('🔑 APP_KEY generated');

        // 3. Migration
        if ($this->option('fresh')) {
            $this->call('migrate:fresh');
            $this->info('🧹 Database di-reset');
        } else {
            $this->call('migrate');
        }

        // 4. Seeder
        $this->call('db:seed');
        $this->info('🌱 Seeder dijalankan');

        // 5. Filament Shield
        if ($this->option('shield')) {
            $this->call('shield:install');
            $this->call('shield:generate', ['--all' => true]);
            $this->call('shield:super-admin');
            $this->info('🛡 Filament Shield terpasang');
        }

        // 6. Optimize
        if ($this->option('optimize')) {
            $this->call('optimize:clear');
            $this->call('optimize');
            $this->info('⚡ Aplikasi di-optimize');
        }

        $this->info('🎉 Instalasi MegaKasir selesai!');
        return Command::SUCCESS;
    }
}
