<?php

namespace App\Filament\Resources\KodeDiskonResource\Pages;

use App\Filament\Resources\KodeDiskonResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditKodeDiskon extends EditRecord
{
    protected static string $resource = KodeDiskonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
