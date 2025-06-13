<?php

namespace App\Filament\Clusters\Pengaturan\Pages;

use App\Filament\Clusters\Pengaturan;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class Backup extends Page
{
    protected static ?string $navigationIcon = 'carbon-ibm-cloud-databases';

    protected static string $view = 'filament.clusters.pengaturan.pages.backup';

    protected static ?string $cluster = Pengaturan::class;

    protected static ?int $navigationSort = 3;

    public function runBackup()
    {
        $exitCode = Artisan::call('backup:run');
        $output = Artisan::output();

        if ($exitCode === 0) {
            Notification::make()
                ->title("Backup berhasil dijalankan")
                ->success()
                ->body("Backup berhasil. Lihat hasil di folder 'megakasir'.")
                ->send();
        } else {
            Notification::make()
                ->title("Backup gagal")
                ->danger()
                ->body("Backup gagal dijalankan. Cek log berikut:\n$output")
                ->send();
        }
    }

    public function getBackupFiles()
    {
        $disk = Storage::disk('local');
        $files = $disk->files('megakasir'); // Sesuaikan dengan direktori output backup

        return collect($files)
            ->sortByDesc(fn ($file) => $disk->lastModified($file))
            ->values()
            ->all();
    }

    public function deleteBackup($file)
    {
        $filePath = "megakasir/{$file}"; // Hilangkan "private/"

        if (!Storage::disk('local')->exists($filePath)) {
            Notification::make()
                ->title("File backup tidak ditemukan: $filePath")
                ->danger()
                ->send();
            return;
        }

        if (Storage::disk('local')->delete($filePath)) {
            Notification::make()
                ->title("Backup $file berhasil dihapus!")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title("Gagal menghapus backup: $filePath")
                ->danger()
                ->send();
        }
    }
}
