<?php

namespace App\Filament\Resources\PengeluaranResource\Pages;

use App\Filament\Resources\PengeluaranResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditPengeluaran extends EditRecord
{
    protected static string $resource = PengeluaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->visible(fn () => $this->record->stok_masuk_id === null && $this->record->stok_keluar_id === null)
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title('Pengeluaran berhasil dihapus')
                ),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Support format baru (auto-sync oleh model)
        $data['tanggal'] = $data['tanggal_pengeluaran'] ?? $this->record->tanggal;
        $data['jumlah'] = $data['jumlah_pengeluaran'] ?? $this->record->jumlah;
        $data['keterangan'] = $data['deskripsi'] ?? $this->record->keterangan;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Pengeluaran berhasil diupdate')
            ->body('Data pengeluaran telah diperbarui.');
    }
}
