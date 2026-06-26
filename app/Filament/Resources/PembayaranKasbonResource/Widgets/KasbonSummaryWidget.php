<?php

namespace App\Filament\Resources\PembayaranKasbonResource\Widgets;

use App\Models\Pelanggan;
use App\Models\PembayaranKasbon;
use App\Models\Transaksi;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KasbonSummaryWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $totalPiutang = Pelanggan::sum('saldo_kasbon');
        $pelangganKasbon = Pelanggan::where('saldo_kasbon', '>', 0)->count();
        $transaksiKasbon = Transaksi::kasbon()
            ->where(fn ($q) => $q
                ->whereNull('status_transaksi')
                ->orWhere('status_transaksi', '!=', 'batal')
            )
            ->count();
        $penerimaanBulanIni = PembayaranKasbon::whereBetween('tanggal_bayar', [
            now()->startOfMonth(),
            now()->endOfMonth(),
        ])->sum('jumlah_bayar');

        return [
            Stat::make('Total Piutang Berjalan', 'Rp ' . number_format($totalPiutang, 0, ',', '.'))
                ->description($pelangganKasbon . ' pelanggan masih ada kasbon')
                ->descriptionIcon('heroicon-o-users')
                ->color($totalPiutang > 0 ? 'danger' : 'success')
                ->chart([]),

            Stat::make('Transaksi Belum Lunas', $transaksiKasbon . ' transaksi')
                ->description('Kasbon yang belum selesai dilunasi')
                ->descriptionIcon('heroicon-o-clock')
                ->color($transaksiKasbon > 0 ? 'warning' : 'success'),

            Stat::make('Penerimaan Bulan Ini', 'Rp ' . number_format($penerimaanBulanIni, 0, ',', '.'))
                ->description('Total bayar kasbon ' . now()->translatedFormat('F Y'))
                ->descriptionIcon('heroicon-o-arrow-trending-up')
                ->color('success'),
        ];
    }
}
