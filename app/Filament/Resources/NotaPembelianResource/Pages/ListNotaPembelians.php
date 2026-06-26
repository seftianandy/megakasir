<?php

namespace App\Filament\Resources\NotaPembelianResource\Pages;

use App\Filament\Resources\NotaPembelianResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListNotaPembelians extends ListRecords
{
    protected static string $resource = NotaPembelianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Buat Nota Baru'),
        ];
    }
}
