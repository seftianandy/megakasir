<?php

namespace App\Filament\Clusters\Pengaturan\Pages;

use App\Filament\Clusters\Pengaturan;
use App\Jobs\CreateBackupJob;
use App\Jobs\RestoreBackupJob;
use App\Models\BackupLog;
use App\Services\BackupService;
use App\Services\RestoreService;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;

class Backup extends Page
{
    use HasPageShield;
    use WithFileUploads;

    protected static ?string $navigationIcon = 'carbon-ibm-cloud-databases';
    protected static string $view = 'filament.clusters.pengaturan.pages.backup';
    protected static ?string $cluster = Pengaturan::class;
    protected static ?int $navigationSort = 4;
    protected static ?string $title = 'Backup & Restore';

    // ---------------------------------------------------------------------------
    // State
    // ---------------------------------------------------------------------------

    public function mount(): void
    {
        $flagPath = storage_path('app/private/needs_backup_sync.json');
        if (file_exists($flagPath)) {
            @unlink($flagPath);
            app(BackupService::class)->syncLogsFromDisk();
        }
    }

    public ?string $activeTab = 'backup';
    public $restoreFile = null;
    public bool $showRestoreConfirm = false;
    public ?string $restoreFileName = null;
    public ?string $restoreTempPath = null;
    public bool $showDeleteConfirm = false;
    public ?int $deleteLogId = null;

    // ---------------------------------------------------------------------------
    // Computed props
    // ---------------------------------------------------------------------------

    #[Computed]
    public function backupLogs()
    {
        return BackupLog::where('type', 'backup')
            ->latest()
            ->limit(50)
            ->get();
    }

    #[Computed]
    public function restoreLogs()
    {
        return BackupLog::where('type', 'restore')
            ->latest()
            ->limit(20)
            ->get();
    }

    #[Computed]
    public function storageStats(): array
    {
        return app(BackupService::class)->getStorageStats();
    }

    #[Computed]
    public function activeBackupJob(): ?BackupLog
    {
        return BackupLog::running()->where('type', 'backup')->latest()->first();
    }

    #[Computed]
    public function activeRestoreJob(): ?BackupLog
    {
        return BackupLog::running()->where('type', 'restore')->latest()->first();
    }

    #[Computed]
    public function isProcessing(): bool
    {
        return BackupLog::running()->exists();
    }

    // ---------------------------------------------------------------------------
    // Actions
    // ---------------------------------------------------------------------------

    public function startBackup(): void
    {
        if ($this->isProcessing) {
            Notification::make()
                ->title('Proses sedang berjalan')
                ->body('Tunggu hingga proses backup/restore sebelumnya selesai.')
                ->warning()
                ->send();

            return;
        }

        $log = BackupLog::create([
            'type' => 'backup',
            'status' => 'pending',
            'progress' => 0,
            'progress_message' => 'Menunggu antrian...',
            'created_by' => Auth::id(),
        ]);

        CreateBackupJob::dispatch($log);

        Notification::make()
            ->title('Backup dijadwalkan')
            ->body('Proses backup telah dimulai di background. Halaman akan terupdate otomatis.')
            ->success()
            ->send();

        unset($this->backupLogs);
        unset($this->activeBackupJob);
        unset($this->isProcessing);
    }

    public function confirmDelete(int $logId): void
    {
        $this->deleteLogId = $logId;
        $this->showDeleteConfirm = true;
    }

    public function cancelDelete(): void
    {
        $this->deleteLogId = null;
        $this->showDeleteConfirm = false;
    }

    public function deleteBackup(): void
    {
        if (! $this->deleteLogId) {
            return;
        }

        $log = BackupLog::find($this->deleteLogId);
        if (! $log) {
            $this->cancelDelete();

            return;
        }

        $deleted = false;
        if ($log->filename) {
            $deleted = app(BackupService::class)->deleteBackupFile($log->filename);
        }

        $log->delete();

        $this->cancelDelete();
        unset($this->backupLogs);
        unset($this->storageStats);

        Notification::make()
            ->title('Backup dihapus')
            ->success()
            ->send();
    }

    public function downloadBackup(int $logId): mixed
    {
        $log = BackupLog::find($logId);
        if (! $log || ! $log->file_path || ! file_exists($log->file_path)) {
            Notification::make()
                ->title('File tidak ditemukan')
                ->body('File backup sudah tidak tersedia.')
                ->danger()
                ->send();

            return null;
        }

        return $this->redirect(route('backup.download', $logId));
    }

    public function updatedRestoreFile(): void
    {
        if (! $this->restoreFile) {
            return;
        }

        $this->restoreFileName = $this->restoreFile->getClientOriginalName();
        $tmpPath = $this->restoreFile->getRealPath();

        $validation = app(RestoreService::class)->validateUploadedFile($tmpPath, $this->restoreFileName);

        if (! $validation['valid']) {
            $this->restoreFile = null;
            $this->restoreFileName = null;
            $this->restoreTempPath = null;

            Notification::make()
                ->title('File tidak valid')
                ->body($validation['message'])
                ->danger()
                ->send();

            return;
        }

        // Move to a persistent temp location (Livewire tmp files get deleted)
        $persistentTmp = storage_path('app/private/temp_restore_' . uniqid() . '.zip');
        copy($tmpPath, $persistentTmp);
        $this->restoreTempPath = $persistentTmp;

        Notification::make()
            ->title('File valid')
            ->body('File backup siap untuk direstore: ' . $this->restoreFileName)
            ->success()
            ->send();
    }

    public function confirmRestore(): void
    {
        if (! $this->restoreTempPath || ! file_exists($this->restoreTempPath)) {
            Notification::make()
                ->title('Tidak ada file yang dipilih')
                ->body('Silakan upload file backup terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        $this->showRestoreConfirm = true;
    }

    public function cancelRestore(): void
    {
        $this->showRestoreConfirm = false;
    }

    public function startRestore(): void
    {
        if ($this->isProcessing) {
            Notification::make()
                ->title('Proses sedang berjalan')
                ->body('Tunggu hingga proses backup/restore sebelumnya selesai.')
                ->warning()
                ->send();
            $this->showRestoreConfirm = false;

            return;
        }

        if (! $this->restoreTempPath || ! file_exists($this->restoreTempPath)) {
            Notification::make()
                ->title('File tidak ditemukan')
                ->body('Silakan upload ulang file backup.')
                ->danger()
                ->send();
            $this->showRestoreConfirm = false;

            return;
        }

        $log = BackupLog::create([
            'type'             => 'restore',
            'status'           => 'pending',
            'progress'         => 0,
            'notes'            => 'Restore dari file: ' . ($this->restoreFileName ?? basename($this->restoreTempPath)),
            'progress_message' => 'Menunggu antrian...',
            'created_by'       => Auth::id(),
        ]);

        // Bersihkan signal file lama agar tidak salah terbaca
        $dir = storage_path('app/private');
        @mkdir($dir, 0755, true);
        foreach ((array) glob($dir . '/restore_signal_*.json') as $f) {
            @unlink($f);
        }

        // Tulis active_restore.json agar halaman login bisa menampilkan progress
        file_put_contents(
            $dir . '/active_restore.json',
            json_encode(['log_id' => $log->id, 'started_at' => now()->toISOString()])
        );

        RestoreBackupJob::dispatch($log, $this->restoreTempPath);

        // Logout dan arahkan ke login — progress dipantau dari sana
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        $this->redirect(route('filament.admin.auth.login'));
    }

    public function refreshProgress(): void
    {
        unset($this->backupLogs);
        unset($this->restoreLogs);
        unset($this->activeBackupJob);
        unset($this->activeRestoreJob);
        unset($this->isProcessing);
        unset($this->storageStats);
    }

    /**
     * Paksa hentikan semua proses yang sedang berjalan.
     * Berguna saat job macet / stuck dan tidak bisa selesai sendiri.
     */
    public function forceStopAll(): void
    {
        $runningJobs = BackupLog::running()->get();
        $count       = $runningJobs->count();

        if ($count === 0) {
            Notification::make()
                ->title('Tidak ada proses yang berjalan')
                ->warning()
                ->send();

            return;
        }

        $hasRestoreJob = $runningJobs->where('type', 'restore')->isNotEmpty();

        BackupLog::running()->update([
            'status'           => 'failed',
            'error_message'    => 'Dihentikan secara manual oleh pengguna.',
            'progress_message' => 'Proses dihentikan paksa.',
            'completed_at'     => now(),
        ]);

        // Bersihkan file tracking restore jika ada restore yang dihentikan
        if ($hasRestoreJob) {
            @unlink(storage_path('app/private/active_restore.json'));
        }

        Log::warning('Backup/Restore: ' . $count . ' proses dihentikan paksa oleh ' . Auth::user()?->name);

        unset($this->backupLogs);
        unset($this->restoreLogs);
        unset($this->activeBackupJob);
        unset($this->activeRestoreJob);
        unset($this->isProcessing);
        unset($this->storageStats);

        Notification::make()
            ->title('Proses dihentikan')
            ->body($count . ' proses yang sedang berjalan telah dihentikan.')
            ->success()
            ->send();
    }
}
