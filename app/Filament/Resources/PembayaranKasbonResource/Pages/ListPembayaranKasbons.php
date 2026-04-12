<?php

namespace App\Filament\Resources\PembayaranKasbonResource\Pages;

use App\Filament\Resources\PembayaranKasbonResource;
use App\Models\PembayaranKasbon;
use App\Models\Transaksi;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPembayaranKasbons extends ListRecords
{
    protected static string $resource = PembayaranKasbonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Catat Pembayaran')
                ->icon('heroicon-o-plus'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            PembayaranKasbonResource\Widgets\KasbonSummaryWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua Pembayaran')
                ->badge(PembayaranKasbon::count()),

            'bulan_ini' => Tab::make('Bulan Ini')
                ->modifyQueryUsing(fn (Builder $q) => $q->whereBetween('tanggal_bayar', [
                    now()->startOfMonth(),
                    now()->endOfMonth(),
                ]))
                ->badge(PembayaranKasbon::whereBetween('tanggal_bayar', [
                    now()->startOfMonth(),
                    now()->endOfMonth(),
                ])->count())
                ->icon('heroicon-o-calendar'),

            'lunas' => Tab::make('Bayar Lunas')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'lunas'))
                ->badge(PembayaranKasbon::where('status', 'lunas')->count())
                ->badgeColor('success')
                ->icon('heroicon-o-check-circle'),

            'sebagian' => Tab::make('Bayar Sebagian')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'sebagian'))
                ->badge(PembayaranKasbon::where('status', 'sebagian')->count())
                ->badgeColor('warning')
                ->icon('heroicon-o-clock'),
        ];
    }
}
