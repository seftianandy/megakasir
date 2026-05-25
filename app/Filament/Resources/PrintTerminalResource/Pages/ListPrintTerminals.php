<?php

namespace App\Filament\Resources\PrintTerminalResource\Pages;

use App\Filament\Resources\PrintTerminalResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPrintTerminals extends ListRecords
{
    protected static string $resource = PrintTerminalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
