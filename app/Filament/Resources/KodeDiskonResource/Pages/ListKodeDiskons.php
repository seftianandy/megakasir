<?php

namespace App\Filament\Resources\KodeDiskonResource\Pages;

use App\Filament\Resources\KodeDiskonResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListKodeDiskons extends ListRecords
{
    protected static string $resource = KodeDiskonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
