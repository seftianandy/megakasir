<?php

namespace App\Filament\Resources\PembayaranKasbonResource\Pages;

use App\Filament\Resources\PembayaranKasbonResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPembayaranKasbons extends ListRecords
{
    protected static string $resource = PembayaranKasbonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Catat Pembayaran')
                ->icon('heroicon-o-plus'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            PembayaranKasbonResource\Widgets\KasbonSummaryWidget::class,
        ];
    }
}
