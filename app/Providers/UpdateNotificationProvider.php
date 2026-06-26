<?php

namespace App\Providers;

use App\Services\AppUpdateService;
use Filament\Notifications\Notification;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;

class UpdateNotificationProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Check for updates setiap kali user login ke panel admin
        if (app()->runningInConsole()) {
            return;
        }

        // Hook into Filament panel boot
        \Filament\Facades\Filament::serving(function () {
            if (!Auth::check()) {
                return;
            }

            // Hanya untuk admin/super_admin
            if (!in_array(Auth::user()->role ?? null, ['super_admin', 'admin'])) {
                return;
            }

            // Check update availability -- peek dari cache saja (tanpa memicu GitHub
            // API call baru). Cek baru ke GitHub hanya terjadi lewat tombol "Cek Update"
            // (atau scheduler harian app:check-update), bukan di setiap request login.
            $updateService = app(AppUpdateService::class);

            if ($updateService->peekHasUpdate()) {
                $latestVersion = $updateService->peekLatestVersion();

                // Kirim notification sekali saja (gunakan session)
                if (!session()->has('update_notification_shown')) {
                    Notification::make()
                        ->title('Update Tersedia!')
                        ->body("Versi {$latestVersion['version']} tersedia. Klik untuk update aplikasi.")
                        ->warning()
                        ->icon('heroicon-o-arrow-path')
                        ->iconColor('warning')
                        ->actions([
                            \Filament\Notifications\Actions\Action::make('update')
                                ->label('Update Sekarang')
                                ->url(route('filament.admin.pengaturan.pages.update-aplikasi'))
                                ->button(),
                            \Filament\Notifications\Actions\Action::make('dismiss')
                                ->label('Nanti')
                                ->close(),
                        ])
                        ->persistent()
                        ->send();

                    session(['update_notification_shown' => true]);
                }
            }
        });
    }
}
