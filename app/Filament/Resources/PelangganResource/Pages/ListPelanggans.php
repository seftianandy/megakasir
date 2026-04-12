<?php

namespace App\Filament\Resources\PelangganResource\Pages;

use App\Filament\Resources\PelangganResource;
use App\Models\Pelanggan;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPelanggans extends ListRecords
{
    protected static string $resource = PelangganResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->icon('heroicon-o-plus'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua Pelanggan')
                ->badge(Pelanggan::withoutTrashed()->count()),

            'ada_kasbon' => Tab::make('Ada Kasbon')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('saldo_kasbon', '>', 0))
                ->badge(Pelanggan::where('saldo_kasbon', '>', 0)->count())
                ->badgeColor('danger')
                ->icon('heroicon-o-exclamation-circle'),

            'lunas' => Tab::make('Sudah Lunas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('saldo_kasbon', '<=', 0))
                ->icon('heroicon-o-check-circle'),
        ];
    }
}
