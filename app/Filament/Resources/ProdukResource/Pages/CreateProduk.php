<?php

namespace App\Filament\Resources\ProdukResource\Pages;

use App\Filament\Resources\ProdukResource;
use App\Models\Produk;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\UniqueConstraintViolationException;

class CreateProduk extends CreateRecord
{
    protected static string $resource = ProdukResource::class;

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        try {
            return parent::handleRecordCreation($data);
        } catch (UniqueConstraintViolationException $e) {
            // Cari produk yang menyebabkan duplikat (aktif maupun soft-deleted)
            $existing = Produk::withTrashed()
                ->where(function ($q) use ($data) {
                    $q->where('nama_produk', $data['nama_produk'])
                      ->orWhere(function ($q2) use ($data) {
                          if (!empty($data['barcode'])) {
                              $q2->where('barcode', $data['barcode']);
                          }
                      });
                })
                ->first();

            $namaKonflik = $existing?->nama_produk ?? $data['nama_produk'];
            $sudahDihapus = $existing?->trashed() ?? false;

            $body = $sudahDihapus
                ? "Produk \"{$namaKonflik}\" sudah pernah ada namun telah dihapus. Pulihkan produk tersebut atau gunakan nama/barcode yang berbeda."
                : "Produk \"{$namaKonflik}\" sudah ditambahkan. Kemungkinan kasir lain baru saja menyimpan produk yang sama.";

            Notification::make()
                ->title('Produk sudah ada')
                ->warning()
                ->body($body)
                ->persistent()
                ->send();

            // Hentikan proses create tanpa melempar error ke user
            $this->halt();
        }
    }
}
