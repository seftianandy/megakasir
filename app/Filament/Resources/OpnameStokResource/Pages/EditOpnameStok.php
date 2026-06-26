<?php

namespace App\Filament\Resources\OpnameStokResource\Pages;

use App\Filament\Resources\OpnameStokResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditOpnameStok extends EditRecord
{
    protected static string $resource = OpnameStokResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
                ->before(function ($record) {
                    if (now()->diffInDays($record->tanggal_opname, true) > 7) {
                        Notification::make()
                            ->title('Tidak dapat menghapus!')
                            ->body('Sesi opname yang sudah lebih dari 7 hari tidak dapat dihapus.')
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
            ->title('Deskripsi berhasil diupdate!')
            ->body('Perubahan deskripsi sesi opname telah disimpan.');
    }

    protected function beforeFill(): void
    {
        if (now()->diffInDays($this->record->tanggal_opname, true) > 7) {
            Notification::make()
                ->title('Tidak dapat mengedit!')
                ->body('Sesi opname yang sudah lebih dari 7 hari tidak dapat diedit. Data sudah terkunci untuk menjaga integritas FIFO.')
                ->danger()
                ->persistent()
                ->send();

            $this->redirect($this->getResource()::getUrl('view', ['record' => $this->record]));
        }
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Jangan tampilkan notifikasi ini kalau sudah terkunci (beforeFill sudah
        // mengirim notifikasi yang lebih spesifik & redirect ke halaman View).
        if (now()->diffInDays($this->record->tanggal_opname, true) <= 7) {
            Notification::make()
                ->title('⚠️ Mode Edit Terbatas')
                ->body('Hanya deskripsi yang dapat diubah. Nomor dan tanggal opname tidak dapat diubah untuk menjaga integritas data FIFO. Buat opname baru jika perlu koreksi stok.')
                ->warning()
                ->persistent()
                ->send();
        }

        return $data;
    }
}
