<?php

namespace App\Filament\Resources\StokMasukResource\Widgets;

use App\Models\NotaPembelian;
use App\Models\StokMasuk;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StokMasukStatsWidget extends BaseWidget
{
    protected static bool $isLazy = true;

    protected int|string|array $columnSpan = 'full';

    protected int $columns = 4;

    protected function getStats(): array
    {
        // Total Stok Masuk Bulan Ini
        $totalBulanIni = StokMasuk::whereMonth('tanggal_masuk', now()->month)
            ->whereYear('tanggal_masuk', now()->year)
            ->count();

        // Total Nilai Pembelian Bulan Ini
        $nilaiPembelianBulanIni = StokMasuk::whereMonth('tanggal_masuk', now()->month)
            ->whereYear('tanggal_masuk', now()->year)
            ->sum(DB::raw('jumlah * harga_beli'));

        // Jumlah Order: count NotaPembelian created this month (by tanggal_order)
        $jumlahOrder = NotaPembelian::whereMonth('tanggal_order', now()->month)
            ->whereYear('tanggal_order', now()->year)
            ->count();

        // Pesanan Dikirim: count NotaPembelian completed this month (by tanggal_selesai)
        $pesananDikirim = NotaPembelian::where('status', NotaPembelian::STATUS_SELESAI)
            ->whereMonth('tanggal_selesai', now()->month)
            ->whereYear('tanggal_selesai', now()->year)
            ->count();

        return [
            Stat::make('Stok Masuk Bulan Ini', $totalBulanIni)
                ->description('Total transaksi stok masuk')
                ->descriptionIcon('heroicon-o-arrow-trending-up')
                ->color('success')
                ->chart([7, 12, 8, 15, 10, 18, $totalBulanIni]),

            Stat::make('Nilai Pembelian Bulan Ini', 'Rp ' . number_format($nilaiPembelianBulanIni, 0, ',', '.'))
                ->description('Total nilai pembelian')
                ->descriptionIcon('heroicon-o-currency-dollar')
                ->color('info'),

            Stat::make('Jumlah Order', $jumlahOrder)
                ->description('Order dibuat bulan ini')
                ->descriptionIcon('heroicon-o-clipboard-document-list')
                ->color('primary'),

            Stat::make('Pesanan Dikirim', $pesananDikirim)
                ->description('Pesanan diterima bulan ini')
                ->descriptionIcon('heroicon-o-truck')
                ->color('success'),
        ];
    }
}
