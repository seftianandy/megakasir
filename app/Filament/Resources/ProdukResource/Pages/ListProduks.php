<?php

namespace App\Filament\Resources\ProdukResource\Pages;

use App\Filament\Resources\ProdukResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use App\Models\Produk;
use Filament\Forms;
use Filament\Notifications\Notification;

class ListProduks extends ListRecords
{
    protected static string $resource = ProdukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('normalisasi_stok')
                ->label('Normalisasi Stok')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->modalHeading('Normalisasi Stok Produk')
                ->modalDescription('Analisa produk dengan stok yang tidak sinkron antara kolom stok produk dan total batch stok masuk yang aktif.')
                ->modalContent(fn () => ProdukResource::renderNormalisasiStokTable(ProdukResource::getStokMismatches()))
                ->modalWidth('4xl')
                ->modalSubmitActionLabel('Normalisasikan Sekarang')
                ->modalSubmitAction(fn ($action) => ProdukResource::getStokMismatches()->isNotEmpty() ? $action : false)
                ->modalCancelActionLabel('Tutup')
                ->action(function () {
                    $count = ProdukResource::normalisasiStok();

                    Notification::make()
                        ->title($count > 0 ? 'Stok Berhasil Dinormalisasi' : 'Tidak Ada yang Perlu Dinormalisasi')
                        ->body($count > 0
                            ? "{$count} produk berhasil disinkronkan stoknya."
                            : 'Semua stok produk sudah sinkron.')
                        ->success()
                        ->send();
                }),
            Actions\Action::make('print_all_barcode')
                ->label('Cetak Semua Barcode')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Cetak Semua Barcode')
                ->modalDescription('Masukkan jumlah copy barcode yang ingin dicetak untuk setiap produk.')
                ->modalSubmitActionLabel('Ya, Cetak Semua')
                ->form([
                    Forms\Components\TextInput::make('copies')
                        ->label('Jumlah Copy')
                        ->numeric()
                        ->default(1)
                        ->minValue(1)
                        ->required(),
                ])
                ->action(function (array $data) {
                    // Ambil hanya produk yang memiliki barcode
                    $products = Produk::whereNotNull('barcode')
                        ->where('barcode', '!=', '')
                        ->get();

                    if ($products->count() === 0) {
                        \Filament\Notifications\Notification::make()
                            ->title('Tidak Ada Barcode')
                            ->body('Tidak ada produk dengan barcode yang bisa dicetak.')
                            ->warning()
                            ->send();
                        return;
                    }

                    return ProdukResource::printBarcodes($products, (int) $data['copies']);
                }),
            // Cetak Semua Label Produk
            Actions\Action::make('cetak_semua_label')
                ->label('Cetak Semua Label')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->form([
                    Forms\Components\TextInput::make('copies')
                        ->label('Jumlah Copy per Produk')
                        ->numeric()
                        ->default(1)
                        ->minValue(1)
                        ->maxValue(10)
                        ->required(),
                ])
                ->modalHeading('Cetak Label Produk')
                ->modalDescription('Cetak label untuk semua produk aktif. Label berisi nama, harga, barcode, dan info diskon/eceran.')
                ->modalSubmitActionLabel('Cetak Sekarang')
                ->action(function (array $data) {
                    $products = Produk::with([
                        'satuanProduk',
                        'kategoriProduk',
                        'hargaEceran' => fn($q) => $q->where('is_active', true),
                        'diskonKuantitas' => fn($q) => $q->where('is_active', true)->orderBy('minimal_qty'),
                    ])->where('is_active', true)->get();

                    if ($products->isEmpty()) {
                        Notification::make()
                            ->title('Tidak Ada Produk Aktif')
                            ->warning()
                            ->send();
                        return;
                    }

                    return ProdukResource::printLabels($products, (int) $data['copies']);
                }),
            Actions\CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ProdukResource\Widgets\DetailProdukWidget::class,
        ];
    }
}
