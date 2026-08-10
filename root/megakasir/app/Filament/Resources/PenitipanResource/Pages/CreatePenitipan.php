<?php

namespace App\Filament\Resources\PenitipanResource\Pages;

use App\Filament\Resources\PenitipanResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreatePenitipan extends CreateRecord
{
    protected static string $resource = PenitipanResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = Auth::id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Penitipan berhasil dibuat — silakan tambahkan barang titipan.';
    }
}
