<?php

namespace App\Filament\Resources\StokMasukResource\Widgets;

use App\Models\StokMasuk;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StokMasukStatsWidget extends BaseWidget
{
    protected static bool $isLazy = true;

    protected int|string|array $columnSpan = 'full';

    protected int $columns = 5;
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

        // Stok Masuk yang Masih Ada Sisa
        $stokMasihAda = StokMasuk::where(function ($query) {
            $query->where('sisa_terkecil', '>', 0)
                  ->orWhere('sisa_jumlah', '>', 0);
        })->count();

        // Stok Masuk yang Sudah Habis
        $stokHabis = StokMasuk::where(function ($query) {
            $query->where('sisa_terkecil', '<=', 0)
                  ->where('sisa_jumlah', '<=', 0);
        })->count();

        // Produk dengan Stok Kritis (< 30%)
        $stokKritis = StokMasuk::where(function ($query) {
            $query->whereRaw('sisa_terkecil > 0 AND sisa_terkecil <= (jumlah_terkecil * 0.3)')
                  ->orWhereRaw('sisa_jumlah > 0 AND sisa_jumlah <= (jumlah * 0.3)');
        })->count();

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

            Stat::make('Batch Masih Tersedia', $stokMasihAda)
                ->description('Batch yang masih ada stok')
                ->descriptionIcon('heroicon-o-check-circle')
                ->color('success'),

            Stat::make('Stok Kritis', $stokKritis)
                ->description('Batch dengan sisa < 30%')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color('warning'),

            Stat::make('Batch Habis', $stokHabis)
                ->description('Batch yang sudah terjual habis')
                ->descriptionIcon('heroicon-o-x-circle')
                ->color('danger'),
        ];
    }
}
