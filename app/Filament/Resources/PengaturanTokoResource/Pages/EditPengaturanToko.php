<?php

namespace App\Filament\Resources\PengaturanTokoResource\Pages;

use App\Filament\Resources\PengaturanTokoResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPengaturanToko extends EditRecord
{
    protected static string $resource = PengaturanTokoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //
        ];
    }
}
