<?php

namespace App\Filament\Resources\NotaPembelianResource\Pages;

use App\Filament\Resources\NotaPembelianResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewNotaPembelian extends ViewRecord
{
    protected static string $resource = NotaPembelianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
