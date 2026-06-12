<?php
// File: app/Filament/Resources/StokPenyesuaianResource/Pages/CreateStokPenyesuaian.php

namespace App\Filament\Resources\StokPenyesuaianResource\Pages;

use App\Filament\Resources\StokPenyesuaianResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class CreateStokPenyesuaian extends CreateRecord
{
    protected static string $resource = StokPenyesuaianResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction(),
            $this->getCreateAnotherFormAction(),
            $this->getCancelFormAction(),
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = Auth::id();

        // Reset state form untuk create another
        if ($this->createAnother) {
            // Clear cache produk yang dipilih sebelumnya
            unset($data['_previous_produk_id']);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        // Jika create another, reset form state
        if ($this->createAnother) {
            $this->form->fill([
                'produk_id' => null,
                'stok_sistem' => null,
                'stok_fisik' => null,
                'selisih' => null,
                'tanggal_penyesuaian' => now()->toDateString(),
                'keterangan' => null,
            ]);
        }
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Penyesuaian stok berhasil!')
            ->body('Stok produk telah disesuaikan sesuai hasil opname.');
    }
}
