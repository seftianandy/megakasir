<?php

namespace App\Filament\Widgets;

use App\Filament\Clusters\Pelaporan\Pages\LaporanKadaluarsaProduk;
use App\Models\StokMasuk;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProdukKadaluarsaWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = true;
    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $mendekati = StokMasuk::mendekatiKadaluarsa()->count();
        $sudah     = StokMasuk::sudahKadaluarsa()->count();

        return [
            Stat::make('Mendekati Kadaluarsa', number_format($mendekati))
                ->description('Kadaluarsa dalam ≤ 30 hari — klik untuk lihat detail')
                ->descriptionIcon('heroicon-o-clock')
                ->icon('heroicon-o-clock')
                ->color('warning')
                ->url(LaporanKadaluarsaProduk::getUrl(['filter' => 'mendekati'])),

            Stat::make('Sudah Kadaluarsa', number_format($sudah))
                ->description('Perlu segera ditindaklanjuti — klik untuk lihat detail')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->icon('heroicon-o-exclamation-triangle')
                ->color('danger')
                ->url(LaporanKadaluarsaProduk::getUrl(['filter' => 'sudah'])),
        ];
    }
}
