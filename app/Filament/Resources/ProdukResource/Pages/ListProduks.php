<?php

namespace App\Filament\Resources\ProdukResource\Pages;

use App\Filament\Resources\ProdukResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use App\Models\Produk;

class ListProduks extends ListRecords
{
    protected static string $resource = ProdukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('print_all_barcode')
                ->label('Cetak Semua Barcode')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Cetak Semua Barcode')
                ->modalDescription('Apakah Anda yakin ingin mencetak barcode untuk semua produk yang memiliki barcode?')
                ->modalSubmitActionLabel('Ya, Cetak Semua')
                ->action(function () {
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

                    return ProdukResource::printBarcodes($products);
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
