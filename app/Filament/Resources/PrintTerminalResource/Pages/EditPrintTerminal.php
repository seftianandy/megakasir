<?php

namespace App\Filament\Resources\PrintTerminalResource\Pages;

use App\Filament\Resources\PrintTerminalResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPrintTerminal extends EditRecord
{
    protected static string $resource = PrintTerminalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
