<?php

namespace App\Filament\Resources\ProdukHargaHistoryResource\Pages;

use App\Filament\Resources\ProdukHargaHistoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProdukHargaHistories extends ListRecords
{
    protected static string $resource = ProdukHargaHistoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }
}
