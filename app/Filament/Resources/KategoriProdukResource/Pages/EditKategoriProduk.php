<?php

namespace App\Filament\Resources\KategoriProdukResource\Pages;

use App\Filament\Resources\KategoriProdukResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Filament\Notifications\Notification;

class EditKategoriProduk extends EditRecord
{
    protected static string $resource = KategoriProdukResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (strtolower($this->record->nama_kategori) === 'jasa') {
            Notification::make()
                ->title('Kategori "Jasa" tidak bisa diubah.')
                ->warning()
                ->send();

            $this->halt();
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        if (strtolower($this->record->nama_kategori) === 'jasa') {
            return []; // Tidak tampilkan aksi apa pun untuk kategori jasa
        }

        return [
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }

    public static function canAccessRecord(Model $record): bool
    {
        return strtolower($record->nama_kategori) !== 'jasa';
    }

}
