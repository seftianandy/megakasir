<?php

namespace App\Filament\Resources\PengaturanPrinterResource\Pages;

use App\Filament\Resources\PengaturanPrinterResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPengaturanPrinter extends EditRecord
{
    protected static string $resource = PengaturanPrinterResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['tipe_koneksi'] ?? null) !== 'local') {
            $data['windows_print_connector'] = null;
            $data['linux_print_connector'] = null;
            $data['macos_print_connector'] = null;
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            // Actions\DeleteAction::make(),
        ];
    }
}
