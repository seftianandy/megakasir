<?php

namespace App\Filament\Resources\NotaPembelianResource\Pages;

use App\Filament\Resources\NotaPembelianResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditNotaPembelian extends EditRecord
{
    protected static string $resource = NotaPembelianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
                ->before(function (Actions\DeleteAction $action) {
                    if ($this->record->stokMasuks()->exists()) {
                        Notification::make()
                            ->title('Tidak Bisa Dihapus')
                            ->body('Nota ini masih memiliki data stok masuk. Hapus data stok masuk terlebih dahulu.')
                            ->danger()
                            ->send();
                        $action->cancel();
                    }
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }

    /**
     * Edit hanya boleh mengubah info header nota (no_nota, tanggal, supplier, keterangan).
     * Untuk mengedit item stok masuk, gunakan RelationManager di halaman view.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Buang items dari data edit — tidak diedit dari sini
        unset($data['items']);
        return $data;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Nota pembelian berhasil diperbarui';
    }
}
