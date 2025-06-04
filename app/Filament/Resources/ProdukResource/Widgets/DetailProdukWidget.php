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
        $stokDiAmbangBatasMinimal = Produk::whereColumn('stok', '<=', 'stok_minimal')->count();
        $stokHabis = Produk::where('stok', '=', 0)->count();

        return [
            Stat::make('', $totalProduk)
                ->description('Total Produk')
                ->descriptionIcon('fluentui-box-24-o', IconPosition::Before),
            Stat::make('', $stokDiAmbangBatasMinimal)
                ->description('Stok Di Ambang Batas Minimal')
                ->descriptionIcon('fluentui-text-bullet-list-square-warning-24-o', IconPosition::Before)
                ->color('warning'),
            Stat::make('', $stokHabis)
                ->description('Stok Habis')
                ->descriptionIcon('fluentui-box-dismiss-24-o', IconPosition::Before)
                ->color('danger'),
        ];
    }
}
