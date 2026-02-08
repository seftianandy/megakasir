<?php

namespace App\Console\Commands;

use App\Services\AppUpdateService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class CheckAppUpdate extends Command
{
    protected $signature = 'app:check-update';

    protected $description = 'Check for available application updates from GitHub';

    public function handle(AppUpdateService $updateService): int
    {
        $this->info('🔍 Checking for updates...');

        // Clear cache untuk force check
        Cache::forget('app_latest_version');

        $current = $updateService->getCurrentVersion();
        $latest = $updateService->getLatestVersion();

        if (!$latest) {
            $this->warn('⚠️  Could not fetch latest version from GitHub.');
            return Command::FAILURE;
        }

        $this->info("Current version: {$current}");
        $this->info("Latest version:  {$latest['version']}");

        if ($updateService->hasUpdate()) {
            $this->warn("🎉 Update available: {$latest['version']}");

            if ($this->option('verbose')) {
                $this->newLine();
                $this->info("Changelog:");
                $this->line($latest['body'] ?? 'No changelog available');
            }

            return Command::SUCCESS;
        }

        $this->info('✅ Application is up to date!');
        return Command::SUCCESS;
    }
}
