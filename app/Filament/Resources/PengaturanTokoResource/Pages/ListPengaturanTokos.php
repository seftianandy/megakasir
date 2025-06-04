<?php

namespace App\Filament\Resources\PengaturanTokoResource\Pages;

use App\Filament\Resources\PengaturanTokoResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPengaturanTokos extends ListRecords
{
    protected static string $resource = PengaturanTokoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }
}
