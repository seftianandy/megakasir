<?php

namespace App\Filament\Resources\PengaturanPrinterResource\Pages;

use App\Filament\Resources\PengaturanPrinterResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPengaturanPrinters extends ListRecords
{
    protected static string $resource = PengaturanPrinterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }
}
