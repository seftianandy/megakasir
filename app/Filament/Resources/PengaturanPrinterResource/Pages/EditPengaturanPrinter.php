<?php

namespace App\Filament\Resources\PengaturanPrinterResource\Pages;

use App\Filament\Resources\PengaturanPrinterResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPengaturanPrinter extends EditRecord
{
    protected static string $resource = PengaturanPrinterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\DeleteAction::make(),
        ];
    }
}
