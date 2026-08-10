<?php

namespace App\Filament\Resources\PenitipanResource\Pages;

use App\Filament\Resources\PenitipanResource;
use App\Models\Penitipan;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPenitipan extends EditRecord
{
    protected static string $resource = PenitipanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),

            // Mulai berjalan
            Actions\Action::make('mulai')
                ->label('Mulai Berjalan')
                ->icon('heroicon-o-play-circle')
                ->color('warning')
                ->visible(fn () => $this->getRecord()->status === 'draft')
                ->requiresConfirmation()
                ->modalHeading('Mulai Penjualan Barang Titipan')
                ->modalDescription('Setelah dimulai, produk titipan akan muncul di kasir. Lanjutkan?')
                ->action(function () {
                    $record = $this->getRecord();

                    if ($record->items()->count() === 0) {
                        Notification::make()
                            ->title('Tidak dapat dimulai!')
                            ->body('Tambahkan minimal satu barang sebelum memulai.')
                            ->danger()
                            ->send();
                        return;
                    }

                    $record->update(['status' => 'berjalan']);

                    $record->items()->each(function ($item) {
                        if ($item->produk) {
                            $item->produk->update(['is_active' => true]);
                        }
                    });

                    Notification::make()
                        ->title('Penitipan dimulai!')
                        ->body("Produk titipan dari {$record->penjual->nama} sudah aktif di kasir.")
                        ->success()
                        ->send();

                    $this->redirect($this->getResource()::getUrl('view', ['record' => $record]));
                }),

            // Selesaikan penitipan
            Actions\Action::make('selesaikan')
                ->label('Selesaikan Penjualan')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn () => $this->getRecord()->status === 'berjalan')
                ->requiresConfirmation()
                ->modalHeading('Selesaikan Penitipan')
                ->modalDescription(fn () => PenitipanResource::buildModalDescriptionSelesai($this->getRecord()))
                ->action(function () {
                    $record = $this->getRecord();
                    $record->load('items');

                    foreach ($record->items as $item) {
                        $sisa = $item->sisa;
                        if ($sisa > 0) {
                            $item->increment('jumlah_dikembalikan', $sisa);
                        }
                    }

                    $record->update([
                        'status'          => 'selesai',
                        'tanggal_selesai' => now(),
                    ]);

                    $record->items()->each(function ($item) {
                        if ($item->produk) {
                            $item->produk->update(['is_active' => false]);
                        }
                    });

                    Notification::make()
                        ->title('Penitipan selesai!')
                        ->body("Periode {$record->kode} telah ditutup.")
                        ->success()
                        ->send();

                    $this->redirect($this->getResource()::getUrl('view', ['record' => $record]));
                }),

            Actions\DeleteAction::make()
                ->visible(fn () => $this->getRecord()->status === 'draft'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Data penitipan berhasil diperbarui';
    }
}
