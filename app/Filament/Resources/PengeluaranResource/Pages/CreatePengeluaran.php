<?php

namespace App\Filament\Resources\PengeluaranResource\Pages;

use App\Filament\Resources\PengeluaranResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;

class CreatePengeluaran extends CreateRecord
{
    protected static string $resource = PengeluaranResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = Auth::id();

        // Support format baru (auto-sync oleh model)
        $data['tanggal'] = $data['tanggal_pengeluaran'] ?? now();
        $data['jumlah'] = $data['jumlah_pengeluaran'] ?? 0;
        $data['keterangan'] = $data['deskripsi'] ?? null;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Pengeluaran berhasil ditambahkan')
            ->body('Data pengeluaran telah tersimpan.');
    }
}
