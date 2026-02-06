<?php
// File: app/Filament/Resources/StokPenyesuaianResource/Pages/EditStokPenyesuaian.php

namespace App\Filament\Resources\StokPenyesuaianResource\Pages;

use App\Filament\Resources\StokPenyesuaianResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditStokPenyesuaian extends EditRecord
{
    protected static string $resource = StokPenyesuaianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
                ->before(function ($record) {
                    // Validasi: tidak bisa hapus jika sudah lama
                    $daysDiff = now()->diffInDays($record->tanggal_penyesuaian);
                    if ($daysDiff > 7) {
                        Notification::make()
                            ->title('Tidak dapat menghapus!')
                            ->body('Penyesuaian stok yang sudah lebih dari 7 hari tidak dapat dihapus.')
                            ->danger()
                            ->send();

                        return false;
                    }
                }),
            Actions\RestoreAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Keterangan berhasil diupdate!')
            ->body('Perubahan keterangan penyesuaian stok telah disimpan.');
    }

    protected function beforeFill(): void
    {
        // Validasi: tidak bisa edit jika sudah lebih dari 7 hari
        $daysDiff = now()->diffInDays($this->record->tanggal_penyesuaian);
        if ($daysDiff > 7) {
            Notification::make()
                ->title('Tidak dapat mengedit!')
                ->body('Penyesuaian stok yang sudah lebih dari 7 hari tidak dapat diedit. Data sudah terkunci untuk menjaga integritas FIFO.')
                ->danger()
                ->persistent()
                ->send();

            redirect($this->getResource()::getUrl('view', ['record' => $this->record]));
        }
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Tampilkan peringatan di form
        Notification::make()
            ->title('⚠️ Mode Edit Terbatas')
            ->body('Hanya keterangan yang dapat diubah. Produk, stok, dan tanggal tidak dapat diubah untuk menjaga integritas data FIFO. Buat penyesuaian baru jika perlu koreksi stok.')
            ->warning()
            ->persistent()
            ->send();

        return $data;
    }
}
