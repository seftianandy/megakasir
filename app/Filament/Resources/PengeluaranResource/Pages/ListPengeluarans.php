<?php

namespace App\Filament\Resources\PengeluaranResource\Pages;

use App\Filament\Resources\PengeluaranResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Pengeluaran;

class ListPengeluarans extends ListRecords
{
    protected static string $resource = PengeluaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Tambah Pengeluaran')
                ->icon('heroicon-o-plus')
                ->color('danger'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            PengeluaranResource\Widgets\PengeluaranStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        $totalSemua = Pengeluaran::count();

        $totalOperasional = Pengeluaran::query()
            ->whereNull('stok_masuk_id')
            ->whereNull('stok_keluar_id')
            ->count();

        $totalPembelian = Pengeluaran::query()
            ->whereNotNull('stok_masuk_id')
            ->count();

        $totalStokKeluar = Pengeluaran::query()
            ->whereNotNull('stok_keluar_id')
            ->count();

        $totalBulanIni = \App\Models\Pengeluaran::where(function ($q) {
            $q->whereBetween('tanggal_pengeluaran', [
                now()->startOfMonth(),
                now()->endOfMonth()
            ])->orWhereBetween('tanggal', [
                now()->startOfMonth(),
                now()->endOfMonth()
            ]);
        })->count();

        $totalHariIni = \App\Models\Pengeluaran::where(function ($q) {
            $q->whereDate('tanggal_pengeluaran', today())
              ->orWhereDate('tanggal', today());
        })->count();

        return [
            'semua' => Tab::make('Semua Pengeluaran')
                ->badge($totalSemua)
                ->badgeColor('gray'),

            'operasional' => Tab::make('Operasional')
                ->modifyQueryUsing(fn (Builder $query) => $query->operasional())
                ->icon('heroicon-o-briefcase')
                ->badge($totalOperasional)
                ->badgeColor('info'),

            'pembelian' => Tab::make('Pembelian Stok')
                ->modifyQueryUsing(fn (Builder $query) => $query->pembelian())
                ->icon('heroicon-o-shopping-cart')
                ->badge($totalPembelian)
                ->badgeColor('warning'),

            'stok_keluar' => Tab::make('Stok Keluar')
                ->modifyQueryUsing(fn (Builder $query) => $query->stokKeluar())
                ->icon('heroicon-o-archive-box-x-mark')
                ->badge($totalStokKeluar)
                ->badgeColor('danger'),

            'bulan_ini' => Tab::make('Bulan Ini')
                ->modifyQueryUsing(fn (Builder $query) => $query->where(function ($q) {
                    $q->whereBetween('tanggal_pengeluaran', [
                        now()->startOfMonth(),
                        now()->endOfMonth()
                    ])->orWhereBetween('tanggal', [
                        now()->startOfMonth(),
                        now()->endOfMonth()
                    ]);
                }))
                ->icon('heroicon-o-calendar')
                ->badge($totalBulanIni)
                ->badgeColor('success'),

            'hari_ini' => Tab::make('Hari Ini')
                ->modifyQueryUsing(fn (Builder $query) => $query->where(function ($q) {
                    $q->whereDate('tanggal_pengeluaran', today())
                      ->orWhereDate('tanggal', today());
                }))
                ->icon('heroicon-o-clock')
                ->badge($totalHariIni)
                ->badgeColor('primary'),
        ];
    }
}
