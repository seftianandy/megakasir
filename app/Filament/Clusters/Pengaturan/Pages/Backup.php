<?php

namespace App\Filament\Clusters\Pengaturan\Pages;

use App\Filament\Clusters\Pengaturan;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;

class Backup extends Page
{
    use HasPageShield;

    protected static ?string $navigationIcon = 'carbon-ibm-cloud-databases';

    protected static string $view = 'filament.clusters.pengaturan.pages.backup';

    protected static ?string $cluster = Pengaturan::class;

    protected static ?int $navigationSort = 4;

    // public static function shouldRegisterNavigation(): bool
    // {
    //     return auth()->user()->hasRole('super_admin');
    // }

    public function runBackup()
    {
        Artisan::call('backup:run');

        Notification::make()
                ->title("Backup berhasil dijalankan")
                ->success()
                ->send();
    }

    public function getBackupFiles()
    {
        return collect(Storage::disk('local')->files('E-Arsip'))
                ->sortByDesc(function ($file) {
                    return Storage::disk('local')->lastModified($file);
                })
                ->values()
                ->all();
    }

    public function deleteBackup($file)
    {
        $filePath = "E-Arsip/{$file}"; // Hilangkan "private/"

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
