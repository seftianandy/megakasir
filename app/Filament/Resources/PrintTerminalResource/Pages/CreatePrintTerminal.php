<?php

namespace App\Filament\Resources\PrintTerminalResource\Pages;

use App\Filament\Resources\PrintTerminalResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreatePrintTerminal extends CreateRecord
{
    protected static string $resource = PrintTerminalResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['terminal_id'] = $data['terminal_id'] ?: (string) Str::uuid();

        return $data;
    }
}
