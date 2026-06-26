<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Throwable;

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
        $this->waitForDatabase();

        if ($this->option('fresh')) {
            $this->cleanStorageForFresh();
            $this->call('migrate:fresh', ['--no-interaction' => true]);
            $this->info('🧹 Database di-reset');
        } else {
            $this->call('migrate', ['--no-interaction' => true]);
        }

        // 4. Seeder
        $this->call('db:seed', ['--no-interaction' => true]);
        $this->info('🌱 Seeder dijalankan');

        // 5. Filament Shield
        if ($this->option('shield')) {

            $panel = 'admin'; // bisa dipindah ke env kalau mau

            // Install Shield (panel = argument)
            $this->call('shield:install', [
                'panel' => $panel,
                '--no-interaction' => true,
            ]);

            // Generate permissions & policies
            $this->call('shield:generate', [
                '--all' => true,
                '--panel' => $panel,
                '--no-interaction' => true,
            ]);

            // Set super admin
            $this->call('shield:super-admin', [
                '--user' => 1,
                '--panel' => $panel,
                '--no-interaction' => true,
            ]);

            $this->info('🛡 Filament Shield terpasang');
        }

        // 6. Optimize
        if ($this->option('optimize')) {
            // PENTING: setiap cache command dipanggil satu-satu lewat Artisan::call()
            // (bukan $this->call()/$this->callSilently(), dan bukan lewat command
            // gabungan `optimize`). `config:cache` secara internal boot ulang
            // Application baru untuk snapshot konfigurasi -- efek sampingnya menukar
            // root Facade global. $this->call() (dipakai juga di dalam command
            // `optimize` bawaan Laravel) tidak pernah mengembalikannya, sehingga
            // command setelahnya (view:cache) gagal resolve komponen Blade icon
            // (mis. <x-heroicon-o-shopping-cart>). Artisan::call() aman karena
            // re-bootstrap kernel (mengembalikan root Facade) di setiap pemanggilan --
            // makanya tiap command di sini dipanggil terpisah, bukan via 'optimize' saja.
            Artisan::call('optimize:clear');
            foreach (['config:cache', 'event:cache', 'route:cache', 'view:cache', 'icons:cache', 'filament:optimize'] as $command) {
                Artisan::call($command);
            }
            $this->info('⚡ Aplikasi di-optimize');
        }

        // 7. Storage link
        if (!file_exists(public_path('storage'))) {
            $this->call('storage:link');
            $this->info('🔗 Storage link dibuat');
        } else {
            $this->warn('⚠️ Storage link sudah ada');
        }

        $this->info('🎉 Instalasi MegaKasir selesai!');
        return Command::SUCCESS;
    }

    protected function cleanStorageForFresh(): void
    {
        $this->info('🗑️  Membersihkan storage files...');

        $dirs = [
            storage_path('app/backups'),
            storage_path('app/private'),
            storage_path('app/livewire-tmp'),
            storage_path('app/temp_backups'),
        ];

        foreach ($dirs as $dir) {
            if (! is_dir($dir)) {
                continue;
            }

            $items = array_merge(
                glob($dir . '/*') ?: [],
                glob($dir . '/.*') ?: []
            );

            foreach ($items as $item) {
                $base = basename($item);
                if ($base === '.' || $base === '..') {
                    continue;
                }
                if (is_file($item)) {
                    unlink($item);
                } elseif (is_dir($item)) {
                    File::deleteDirectory($item);
                }
            }

            $this->info("   Cleared: {$dir}");
        }
    }

    protected function waitForDatabase(): void
    {
        $this->info('⏳ Menunggu database siap...');

        $maxRetries = 30;
        $retry = 0;

        while ($retry < $maxRetries) {
            try {
                DB::connection()->getPdo();
                $this->info('✅ Database siap');
                return;
            } catch (Throwable) {
                $retry++;
                $this->warn("   Retry {$retry}/{$maxRetries}...");
                sleep(2);
            }
        }

        $this->error('❌ Database tidak siap setelah menunggu');
        exit(1);
    }
}
