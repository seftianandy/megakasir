<?php

namespace App\Filament\Clusters\Pengaturan\Pages;

use App\Filament\Clusters\Pengaturan;
use App\Services\AppUpdateService;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Illuminate\Support\Facades\Cache;

class UpdateAplikasi extends Page
{
    use HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-path';

    protected static string $view = 'filament.clusters.pengaturan.pages.update-aplikasi';

    protected static ?string $cluster = Pengaturan::class;

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Update Aplikasi';

    protected static ?string $title = 'Update Aplikasi';

    public string $osName = '';
    public string $currentVersion = '';
    public string $currentCommit = '';
    public string $currentBranch = '';
    public ?array $latestVersion = null;
    public bool $hasUpdate = false;
    public string $updateLog = '';
    public array $localCommits = [];
    public bool $isUpdating = false;

    protected AppUpdateService $updateService;

    public function boot(AppUpdateService $updateService): void
    {
        $this->updateService = $updateService;
    }

    public function mount(): void
    {
        $this->osName = PHP_OS_FAMILY;
        // Saat halaman dibuka, JANGAN langsung hit GitHub API -- cukup tampilkan
        // info lokal + status dari cache (hasil cek terakhir/scheduler). Cek baru
        // ke GitHub hanya dipicu lewat tombol "Cek Update" (lihat checkForUpdates()).
        $this->loadVersionInfo(checkRemote: false);
    }

    /**
     * Load version information.
     *
     * @param bool $checkRemote  true = hit GitHub API (dipanggil dari tombol "Cek Update").
     *                           false = hanya peek dari cache, tanpa network call.
     */
    public function loadVersionInfo(bool $checkRemote = false): void
    {
        $this->currentVersion = $this->updateService->getCurrentVersion();
        $this->currentCommit = $this->updateService->getCurrentCommit();
        $this->currentBranch = $this->updateService->getCurrentBranch();
        $this->localCommits = $this->updateService->getLocalCommits(10);

        if ($checkRemote) {
            $this->latestVersion = $this->updateService->getLatestVersion();
            $this->hasUpdate = $this->updateService->hasUpdate();
        } else {
            $this->latestVersion = $this->updateService->peekLatestVersion();
            $this->hasUpdate = $this->updateService->peekHasUpdate();
        }
    }

    /**
     * Check for updates manually
     */
    public function checkForUpdates(): void
    {
        // Clear kedua cache agar force re-check dari GitHub dan git lokal
        Cache::forget('app_latest_version');
        Cache::forget('app_current_version');

        $this->loadVersionInfo(checkRemote: true);

        if ($this->hasUpdate) {
            Notification::make()
                ->title('Update Tersedia!')
                ->body("Versi terbaru {$this->latestVersion['version']} tersedia.")
                ->success()
                ->icon('heroicon-o-arrow-path')
                ->iconColor('success')
                ->send();
        } else {
            Notification::make()
                ->title('Aplikasi Sudah Terbaru')
                ->body('Anda sudah menggunakan versi terbaru.')
                ->info()
                ->icon('heroicon-o-check-circle')
                ->send();
        }
    }

    /**
     * Run update process
     */
    public function runUpdate(): void
    {
        if ($this->isUpdating) {
            return;
        }

        // Hapus batas waktu eksekusi karena proses update bisa memakan waktu lama
        set_time_limit(0);

        $this->isUpdating = true;
        $this->updateLog = "🚀 Memulai proses update...\n\n";

        try {
            foreach ($this->updateService->executeUpdate() as $output) {
                $this->updateLog .= $output;
                $this->dispatch('log-updated');
                usleep(100000); // 100ms delay
            }

            // Reload version info
            $this->loadVersionInfo();

            $this->dispatch('update-completed');

            Notification::make()
                ->title('Update Berhasil!')
                ->body('Halaman akan di-reload otomatis dalam 10 detik.')
                ->success()
                ->duration(10000)
                ->send();

        } catch (\Exception $e) {
            $this->updateLog .= "\n❌ Error: " . $e->getMessage() . "\n";

            Notification::make()
                ->title('Update Gagal')
                ->body('Terjadi kesalahan saat update: ' . $e->getMessage())
                ->danger()
                ->send();
        } finally {
            $this->isUpdating = false;
        }
    }

    /**
     * Get navigation badge
     */
    public static function getNavigationBadge(): ?string
    {
        // Badge dievaluasi di setiap render sidebar -- pakai peek (cache only)
        // supaya tidak ada GitHub API call otomatis selain dari tombol "Cek Update".
        $updateService = app(AppUpdateService::class);
        return $updateService->peekHasUpdate() ? '1' : null;
    }

    /**
     * Get navigation badge color
     */
    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /**
     * Get navigation badge tooltip
     */
    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Update tersedia';
    }
}
