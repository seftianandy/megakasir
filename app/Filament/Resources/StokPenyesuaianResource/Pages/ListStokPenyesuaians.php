<?php

namespace App\Filament\Resources\StokPenyesuaianResource\Pages;

use App\Filament\Resources\StokPenyesuaianResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListStokPenyesuaians extends ListRecords
{
    protected static string $resource = StokPenyesuaianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Tambah Penyesuaian Stok'),
        ];
    }
}
