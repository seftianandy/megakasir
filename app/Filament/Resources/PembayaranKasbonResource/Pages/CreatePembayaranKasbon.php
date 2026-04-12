<?php

namespace App\Filament\Resources\PembayaranKasbonResource\Pages;

use App\Filament\Resources\PembayaranKasbonResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePembayaranKasbon extends CreateRecord
{
    protected static string $resource = PembayaranKasbonResource::class;

    protected static ?string $title = 'Catat Pembayaran Kasbon';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        if (empty($data['tanggal_bayar'])) {
            $data['tanggal_bayar'] = now();
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Pembayaran kasbon berhasil dicatat';
    }
}
