<?php

namespace App\Filament\Resources\ProdukHargaHistoryResource\Pages;

use App\Filament\Resources\ProdukHargaHistoryResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProdukHargaHistory extends EditRecord
{
    protected static string $resource = ProdukHargaHistoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\DeleteAction::make(),
        ];
    }
}
