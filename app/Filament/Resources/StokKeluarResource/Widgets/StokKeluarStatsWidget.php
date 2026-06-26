<?php

namespace App\Filament\Resources\StokKeluarResource\Widgets;

use App\Models\StokKeluar;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StokKeluarStatsWidget extends BaseWidget
{
    protected static bool $isLazy = true;

    protected int|string|array $columnSpan = 'full';

    protected int $columns = 4;

    protected function getStats(): array
    {
        $month = now()->month;
        $year  = now()->year;

        // Total item stok keluar bulan ini
        $totalItem = StokKeluar::whereMonth('tanggal_keluar', $month)
            ->whereYear('tanggal_keluar', $year)
            ->sum('jumlah');

        // Nilai kerugian bulan ini (jumlah × harga_beli)
        $nilaiKerugian = StokKeluar::whereMonth('tanggal_keluar', $month)
            ->whereYear('tanggal_keluar', $year)
            ->sum(DB::raw('jumlah * harga_beli'));

        // Jumlah transaksi (record) bulan ini
        $jumlahTransaksi = StokKeluar::whereMonth('tanggal_keluar', $month)
            ->whereYear('tanggal_keluar', $year)
            ->count();

        // Kategori tertinggi (paling sering) bulan ini
        $kategoriTop = StokKeluar::whereMonth('tanggal_keluar', $month)
            ->whereYear('tanggal_keluar', $year)
            ->whereNotNull('kategori_keluar')
            ->select('kategori_keluar', DB::raw('COUNT(*) as total'))
            ->groupBy('kategori_keluar')
            ->orderByDesc('total')
            ->first();

        $kategoriLabel = $kategoriTop ? $kategoriTop->kategori_keluar : '—';
        $kategoriCount = $kategoriTop ? $kategoriTop->total . 'x' : '';

        return [
            Stat::make('Stok Keluar Bulan Ini', number_format($totalItem, 0, ',', '.'))
                ->description('Total item keluar')
                ->descriptionIcon('heroicon-o-arrow-trending-down')
                ->color('danger')
                ->chart([3, 5, 2, 8, 4, 6, $totalItem > 0 ? min($totalItem, 99) : 0]),

            Stat::make('Nilai Kerugian Bulan Ini', 'Rp ' . number_format($nilaiKerugian, 0, ',', '.'))
                ->description('Total nilai kerugian')
                ->descriptionIcon('heroicon-o-currency-dollar')
                ->color('warning'),

            Stat::make('Jumlah Transaksi', $jumlahTransaksi)
                ->description('Transaksi stok keluar')
                ->descriptionIcon('heroicon-o-clipboard-document-list')
                ->color('primary'),

            Stat::make('Kategori Tertinggi', $kategoriLabel)
                ->description($kategoriCount ?: 'Belum ada data')
                ->descriptionIcon('heroicon-o-tag')
                ->color('info'),
        ];
    }
}
