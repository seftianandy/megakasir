<?php
// File: app/Filament/Resources/StokPenyesuaianResource/Pages/ListStokPenyesuaians.php

namespace App\Filament\Resources\StokPenyesuaianResource\Pages;

use App\Filament\Resources\StokPenyesuaianResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListStokPenyesuaians extends ListRecords
{
    protected static string $resource = StokPenyesuaianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Buat Penyesuaian Stok')
                ->icon('heroicon-o-plus'),

            Actions\Action::make('export')
                ->label('Export Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    return $this->export();
                }),
        ];
    }

    public function export()
    {
        $tab = $this->activeTab ?? 'semua';

        $query = static::getResource()::getEloquentQuery();

        // Filter berdasarkan tab aktif
        switch ($tab) {
            case 'bulan_ini':
                $query->whereMonth('tanggal_penyesuaian', now()->month)
                      ->whereYear('tanggal_penyesuaian', now()->year);
                break;
            case 'kelebihan':
                $query->where('selisih', '>', 0);
                break;
            case 'kekurangan':
                $query->where('selisih', '<', 0);
                break;
        }

        $penyesuaians = $query->with(['produk.kategoriProduk', 'user'])
            ->orderBy('tanggal_penyesuaian', 'desc')
            ->get();

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\StokPenyesuaianExport($penyesuaians),
            'laporan-stok-opname-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua')
                ->badge(fn () => static::getResource()::getEloquentQuery()->count()),

            'bulan_ini' => Tab::make('Bulan Ini')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereMonth('tanggal_penyesuaian', now()->month))
                ->badge(fn () => static::getResource()::getEloquentQuery()->whereMonth('tanggal_penyesuaian', now()->month)->count()),

            'kelebihan' => Tab::make('Kelebihan Stok')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('selisih', '>', 0))
                ->badge(fn () => static::getResource()::getEloquentQuery()->where('selisih', '>', 0)->count())
                ->badgeColor('success'),

            'kekurangan' => Tab::make('Kekurangan Stok')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('selisih', '<', 0))
                ->badge(fn () => static::getResource()::getEloquentQuery()->where('selisih', '<', 0)->count())
                ->badgeColor('danger'),
        ];
    }
}
