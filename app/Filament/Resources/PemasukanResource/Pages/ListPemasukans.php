<?php

namespace App\Filament\Resources\PemasukanResource\Pages;

use App\Filament\Resources\PemasukanResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPemasukans extends ListRecords
{
    protected static string $resource = PemasukanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->icon('heroicon-o-plus'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            PemasukanResource\Widgets\PemasukanStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua Pemasukan'),

            'saldo_awal' => Tab::make('Saldo Awal')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('tipe_pemasukan', 'saldo_awal'))
                ->icon('heroicon-o-banknotes'),

            'modal_tambahan' => Tab::make('Modal Tambahan')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('tipe_pemasukan', 'modal_tambahan'))
                ->icon('heroicon-o-currency-dollar'),

            'bagi_hasil' => Tab::make('Bagi Hasil')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('tipe_pemasukan', 'bagi_hasil'))
                ->icon('heroicon-o-chart-pie'),

            'bulan_ini' => Tab::make('Bulan Ini')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereBetween('tanggal', [
                    now()->startOfMonth(),
                    now()->endOfMonth()
                ]))
                ->badge(fn () => \App\Models\Pemasukan::whereBetween('tanggal', [
                    now()->startOfMonth(),
                    now()->endOfMonth()
                ])->count()),
        ];
    }
}
