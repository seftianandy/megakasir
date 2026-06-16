<?php

namespace App\Filament\Resources\NotaPembelianResource\Pages;

use App\Filament\Resources\NotaPembelianResource;
use App\Models\NotaPembelian;
use App\Models\StokMasuk;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateNotaPembelian extends CreateRecord
{
    protected static string $resource = NotaPembelianResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }

    /**
     * Override handleRecordCreation agar kita bisa:
     * 1. Buat NotaPembelian terlebih dahulu
     * 2. Lalu buat StokMasuk untuk setiap item (trigger observer)
     * 3. Update total_nilai di nota
     */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            // Pastikan nomor nota unik jika auto-generated
            if ($data['is_auto_generated'] ?? false) {
                // Re-generate jika ternyata sudah dipakai (race condition)
                while (NotaPembelian::where('no_nota', $data['no_nota'])->exists()) {
                    $data['no_nota'] = NotaPembelian::generateNoNota();
                }
            }

            $data['user_id'] = auth()->id();

            /** @var NotaPembelian $nota */
            $nota = NotaPembelian::create($data);

            // Buat satu StokMasuk per item — observer akan otomatis:
            // - update stok produk
            // - buat Pengeluaran
            // - buat jurnal
            foreach ($items as $item) {
                if (empty($item['produk_id'])) continue;

                StokMasuk::create([
                    'nota_pembelian_id' => $nota->id,
                    'produk_id'         => $item['produk_id'],
                    'jumlah'            => $item['jumlah'] ?? 1,
                    'harga_beli'        => $item['harga_beli'] ?? 0,
                    'satuan_id'         => $item['satuan_id'] ?? null,
                    'tanggal_masuk'     => $item['tanggal_masuk'] ?? $nota->tanggal_nota,
                    'keterangan'        => $item['keterangan'] ?? null,
                    'user_id'           => auth()->id(),
                ]);
            }

            // Hitung total setelah semua stok masuk terbuat
            $nota->recalculateTotal();

            return $nota;
        });
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        $itemCount = count(request()->input('data.items', []));
        return "Nota pembelian berhasil dibuat ({$this->record->stokMasuks()->count()} item stok masuk ditambahkan)";
    }
}
