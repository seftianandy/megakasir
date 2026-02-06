<?php

namespace App\Filament\Resources\PajakPpnResource\Pages;

use App\Filament\Resources\PajakPpnResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPajakPpns extends ListRecords
{
    protected static string $resource = PajakPpnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
