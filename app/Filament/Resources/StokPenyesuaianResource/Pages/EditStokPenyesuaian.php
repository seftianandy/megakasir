<?php

namespace App\Filament\Resources\StokPenyesuaianResource\Pages;

use App\Filament\Resources\StokPenyesuaianResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditStokPenyesuaian extends EditRecord
{
    protected static string $resource = StokPenyesuaianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
