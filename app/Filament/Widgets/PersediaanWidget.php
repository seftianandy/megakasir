<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Produk;
use App\Models\StokMasuk;
use Illuminate\Support\Facades\DB;

class PersediaanWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = true;
    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        // =========================
        // NILAI PERSEDIAAN (FIFO)
        // =========================
        $nilaiPersediaan = StokMasuk::where('sisa_jumlah', '>', 0)
            ->sum(DB::raw('sisa_jumlah * harga_beli'));

        // =========================
        // STOK HABIS
        // =========================
        $stokHabis = Produk::where('stok', 0)->count();

        // =========================
        // STOK MENIPIS
        // =========================
        $stokMenipis = Produk::whereColumn('stok', '<', 'stok_minimal')
            ->where('stok', '>', 0)
            ->count();

        // =========================
        // PRODUK KRITIS (< 50%)
        // =========================
        $produkKritis = Produk::whereRaw('stok < (stok_minimal * 0.5)')
            ->count();

        return [
            Stat::make('Nilai Persediaan', 'Rp ' . number_format($nilaiPersediaan, 0, ',', '.'))
                ->description('Aset stok (FIFO)')
                ->color('primary'),

            Stat::make('Stok Menipis', number_format($stokMenipis))
                ->description('Di bawah stok minimal')
                ->color('warning'),

            Stat::make('Stok Habis', number_format($stokHabis))
                ->description('Perlu restok')
                ->color('danger'),

            Stat::make('Produk Kritis', number_format($produkKritis))
                ->description('< 50% stok minimal')
                ->color('danger'),
        ];
    }
}
