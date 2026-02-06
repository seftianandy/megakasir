<?php

namespace App\Filament\Resources\ShiftKerjaResource\Pages;

use App\Filament\Resources\ShiftKerjaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditShiftKerja extends EditRecord
{
    protected static string $resource = ShiftKerjaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
