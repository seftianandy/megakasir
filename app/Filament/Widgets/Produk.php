<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class Produk extends BaseWidget
{
    protected function getStats(): array
    {
        $totalProduk = \App\Models\Produk::count();
        $totalJasa = \App\Models\Produk::whereHas('kategoriProduk', function ($query) {
                        $query->whereRaw('LOWER(nama_kategori) = ?', ['jasa']);
                    })->count();
        $stokDiAmbangBatasMinimal = \App\Models\Produk::whereColumn('stok', '<=', 'stok_minimal')
                                ->where('stok', '>', 0) // Tambahan opsional: hindari stok 0 yang sudah dihitung di "stok habis"
                                ->whereHas('kategoriProduk', function ($query) {
                                    $query->whereRaw('LOWER(nama_kategori) != ?', ['jasa']);
                                })
                                ->count();
        $stokHabis = \App\Models\Produk::where('stok', 0)
                    ->whereHas('kategoriProduk', function ($query) {
                        $query->whereRaw('LOWER(nama_kategori) != ?', ['jasa']);
                    }) ->count();

        return [
            Stat::make('Total Produk', $totalProduk)
                ->icon('fluentui-box-24-o')
                ->description('Lihat semua data')
                ->descriptionIcon('heroicon-m-arrow-right')
                ->extraAttributes([
                    'class' => 'cursor-pointer',
                    'onclick' => "window.location.href='/admin/data-produk/produks'",
                ]),
            Stat::make('Total Produk Jasa', $totalJasa)
                ->icon('fluentui-layer-diagonal-20')
                ->description('Lihat semua data')
                ->descriptionIcon('heroicon-m-arrow-right')
                ->extraAttributes([
                    'class' => 'cursor-pointer',
                    'onclick' => "window.location.href='/admin/data-produk/produks'",
                ]),
            Stat::make('Stok Di Ambang Batas Minimal', $stokDiAmbangBatasMinimal)
                ->icon('fluentui-text-bullet-list-square-warning-24-o')
                ->description('Lihat semua data')
                ->descriptionIcon('heroicon-m-arrow-right')
                ->extraAttributes([
                    'class' => 'cursor-pointer',
                    'onclick' => "window.location.href='/admin/data-produk/produks'",
                ]),
            Stat::make('Stok Habis', $stokHabis)
                ->icon('fluentui-box-dismiss-24-o')
                ->description('Lihat semua produk')
                ->descriptionIcon('heroicon-m-arrow-right')
                ->extraAttributes([
                    'class' => 'cursor-pointer',
                    'onclick' => "window.location.href='/admin/data-produk/produks'",
                ]),
        ];
    }
}
