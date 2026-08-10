<?php

namespace App\Filament\Resources\PenitipanResource\Pages;

use App\Filament\Resources\PenitipanResource;
use App\Models\Penitipan;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPenitipans extends ListRecords
{
    protected static string $resource = PenitipanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Tambah Penitipan')
                ->icon('heroicon-o-plus'),
        ];
    }

    public function getTabs(): array
    {
        $semua    = Penitipan::count();
        $draft    = Penitipan::where('status', 'draft')->count();
        $berjalan = Penitipan::where('status', 'berjalan')->count();
        $selesai  = Penitipan::where('status', 'selesai')->count();

        return [
            'semua' => Tab::make('Semua')
                ->badge($semua)
                ->badgeColor('gray'),

            'berjalan' => Tab::make('Berjalan')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'berjalan'))
                ->icon('heroicon-o-play-circle')
                ->badge($berjalan)
                ->badgeColor('warning'),

            'draft' => Tab::make('Draft')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'draft'))
                ->icon('heroicon-o-pencil')
                ->badge($draft)
                ->badgeColor('gray'),

            'selesai' => Tab::make('Selesai')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'selesai'))
                ->icon('heroicon-o-check-circle')
                ->badge($selesai)
                ->badgeColor('success'),
        ];
    }
}
