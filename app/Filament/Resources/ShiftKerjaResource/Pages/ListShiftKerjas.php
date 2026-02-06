<?php

namespace App\Filament\Resources\ShiftKerjaResource\Pages;

use App\Filament\Resources\ShiftKerjaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListShiftKerjas extends ListRecords
{
    protected static string $resource = ShiftKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
