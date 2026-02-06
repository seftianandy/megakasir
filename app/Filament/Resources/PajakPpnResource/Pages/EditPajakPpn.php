<?php

namespace App\Filament\Resources\PajakPpnResource\Pages;

use App\Filament\Resources\PajakPpnResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPajakPpn extends EditRecord
{
    protected static string $resource = PajakPpnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
