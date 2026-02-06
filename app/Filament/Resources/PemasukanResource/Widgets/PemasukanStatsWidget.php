<?php

namespace App\Filament\Resources\PemasukanResource\Widgets;

use App\Models\Pemasukan;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PemasukanStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $totalPemasukan = Pemasukan::sum('jumlah');
        $pemasukanBulanIni = Pemasukan::whereBetween('tanggal', [
            now()->startOfMonth(),
            now()->endOfMonth()
        ])->sum('jumlah');

        $saldoAwal = Pemasukan::saldoAwal()->sum('jumlah');

        return [
            Stat::make('Total Pemasukan', 'Rp ' . number_format($totalPemasukan, 0, ',', '.'))
                ->description('Semua pemasukan')
                ->descriptionIcon('heroicon-o-arrow-trending-up')
                ->color('success'),

            Stat::make('Pemasukan Bulan Ini', 'Rp ' . number_format($pemasukanBulanIni, 0, ',', '.'))
                ->description(now()->format('F Y'))
                ->descriptionIcon('heroicon-o-calendar')
                ->color('info'),

            Stat::make('Total Saldo Awal', 'Rp ' . number_format($saldoAwal, 0, ',', '.'))
                ->description('Modal awal toko')
                ->descriptionIcon('heroicon-o-banknotes')
                ->color('warning'),
        ];
    }
}
