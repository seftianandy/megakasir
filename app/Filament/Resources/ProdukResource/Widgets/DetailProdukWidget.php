<?php

namespace App\Filament\Resources\ProdukResource\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Produk;

class DetailProdukWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $totalProduk = Produk::count();
        $totalJasa = Produk::whereHas('kategoriProduk', function ($query) {
                        $query->whereRaw('LOWER(nama_kategori) = ?', ['jasa']);
                    })->count();
        $stokDiAmbangBatasMinimal = Produk::whereColumn('stok', '<=', 'stok_minimal')
                                ->where('stok', '>', 0) // Tambahan opsional: hindari stok 0 yang sudah dihitung di "stok habis"
                                ->whereHas('kategoriProduk', function ($query) {
                                    $query->whereRaw('LOWER(nama_kategori) != ?', ['jasa']);
                                })
                                ->count();
        $stokHabis = Produk::where('stok', 0)
                    ->whereHas('kategoriProduk', function ($query) {
                        $query->whereRaw('LOWER(nama_kategori) != ?', ['jasa']);
                    }) ->count();

        return [
            Stat::make('', $totalProduk)
                ->description('Total Produk')
                ->descriptionIcon('fluentui-box-24', IconPosition::Before),
            Stat::make('', $totalJasa)
                ->description('Total Produk Jasa')
                ->descriptionIcon('fluentui-layer-diagonal-20', IconPosition::Before),
            Stat::make('', $stokDiAmbangBatasMinimal)
                ->description('Stok Di Batas Minimal')
                ->descriptionIcon('fluentui-text-bullet-list-square-warning-24-o', IconPosition::Before)
                ->color('warning'),
            Stat::make('', $stokHabis)
                ->description('Stok Habis')
                ->descriptionIcon('fluentui-box-dismiss-24-o', IconPosition::Before)
                ->color('danger'),
        ];
    }
}
