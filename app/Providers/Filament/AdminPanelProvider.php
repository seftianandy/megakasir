<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\Support\Enums\MaxWidth;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Filament\Navigation\MenuItem;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Swis\Filament\Backgrounds\FilamentBackgroundsPlugin;
use Swis\Filament\Backgrounds\ImageProviders\MyImages;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->colors([
                'primary' => '#018390',
                'danger' => Color::Red,
                'gray' => Color::Zinc,
                'info' => Color::Blue,
                'success' => Color::Green,
                'warning' => Color::Amber,
            ])
            ->topNavigation()
            ->breadcrumbs(false)
            ->userMenuItems([
                MenuItem::make()
                    ->label('Pengaturan')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->url('/admin/pengaturan/pengaturan-toko'),
            ])
            ->navigationGroups([
                \Filament\Navigation\NavigationGroup::make()
                    ->label('Mutasi Stok')
                    ->icon('fluentui-box-search-24-o'),
            ])
            // ->spa()
            ->spaUrlExceptions(fn (): array => [
                url('/admin/kasir'),
            ])
            ->brandName('Megakasir')
            ->brandLogo(asset('images/logo.png'))
            ->brandLogoHeight('3.5rem')
            ->favicon(asset('images/icon.png'))
            ->maxContentWidth(MaxWidth::Full)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->renderHook('panels::head.end', fn () => view('filament.components.pwa-head'))
            ->renderHook('panels::head.end', fn () => view('filament.components.kasir-fullscreen'))
            ->renderHook('panels::body.end', fn () => view('filament.components.admin-footer'))
            ->renderHook('panels::body.end', function (): string {
                if (! file_exists(storage_path('app/private/active_restore.json'))) {
                    return '';
                }
                return view('restore-progress-modal')->render();
            })
            ->pages([
                \App\Filament\Pages\Dashboard::class,
            ])
            // ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                // 1️⃣ Peringatan produk kadaluarsa (prioritas tinggi)
                \App\Filament\Widgets\ProdukKadaluarsaDashboardWidget::class,
                \App\Filament\Widgets\ProdukKadaluarsaWidget::class,

                // 2️⃣ Ringkasan inti bisnis
                \App\Filament\Widgets\RingkasanBisnisWidget::class,

                // 3️⃣ Arus kas bersih
                \App\Filament\Widgets\ArusKasWidget::class,

                // 4️⃣ Persediaan FIFO (aset / neraca)
                \App\Filament\Widgets\PersediaanWidget::class,

                // 5️⃣ Grafik penjualan vs HPP FIFO
                \App\Filament\Widgets\GrafikPenjualanVsHppWidget::class,

                // 6️⃣ Grafik laba kotor harian
                \App\Filament\Widgets\GrafikLabaHarianWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->gridColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 3
                    ])
                    ->sectionColumnSpan(1)
                    ->checkboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 4,
                    ])
                    ->resourceCheckboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                    ]),
                FilamentBackgroundsPlugin::make()
                    ->showAttribution(false)
                    ->imageProvider(
                        MyImages::make()
                            ->directory('images/backgrounds')
                    ),
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
