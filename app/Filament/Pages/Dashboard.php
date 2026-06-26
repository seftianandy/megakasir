<?php

namespace App\Filament\Pages;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Beranda';
    protected static ?string $title = 'Beranda';
    protected static ?string $navigationIcon = 'heroicon-o-home';

    public function getWidgets(): array
    {
        return [
            \App\Filament\Widgets\ProdukKadaluarsaDashboardWidget::class,
            \App\Filament\Widgets\RingkasanBisnisWidget::class,
            \App\Filament\Widgets\ArusKasWidget::class,
            \App\Filament\Widgets\PersediaanWidget::class,
            \App\Filament\Widgets\GrafikPenjualanVsHppWidget::class,
            \App\Filament\Widgets\GrafikLabaHarianWidget::class,
        ];
    }
}
