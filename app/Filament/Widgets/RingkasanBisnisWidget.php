<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Transaksi;
use App\Models\DetailTransaksi;
use Illuminate\Support\Carbon;

class RingkasanBisnisWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = true;
    protected function getStats(): array
    {
        $mulai = now()->startOfMonth();
        $akhir = now()->endOfDay();

        // Omzet
        $omzet = Transaksi::whereBetween('tanggal_transaksi', [$mulai, $akhir])
            ->where('status_transaksi', '!=', 'batal')
            ->sum('grand_total');

        // HPP FIFO (hasil final, bukan hitung ulang)
        $totalHpp = DetailTransaksi::whereHas('transaksi', function ($q) use ($mulai, $akhir) {
                $q->whereBetween('tanggal_transaksi', [$mulai, $akhir])
                  ->where('status_transaksi', '!=', 'batal');
            })
            ->sum('total_hpp');

        $labaKotor = $omzet - $totalHpp;
        $margin = $omzet > 0 ? ($labaKotor / $omzet) * 100 : 0;

        return [
            Stat::make('Omzet', 'Rp ' . number_format($omzet, 0, ',', '.'))
                ->description('Total Penjualan')
                ->color('success'),

            Stat::make('HPP (FIFO)', 'Rp ' . number_format($totalHpp, 0, ',', '.'))
                ->description('Harga Pokok Penjualan')
                ->color('danger'),

            Stat::make('Laba Kotor', 'Rp ' . number_format($labaKotor, 0, ',', '.'))
                ->description('Omzet - HPP')
                ->color($labaKotor >= 0 ? 'success' : 'danger'),

            Stat::make('Margin', number_format($margin, 2) . '%')
                ->description('Laba / Omzet')
                ->color('primary'),
        ];
    }
}
