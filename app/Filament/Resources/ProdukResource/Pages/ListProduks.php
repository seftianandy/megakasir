<?php

namespace App\Filament\Resources\ProdukResource\Pages;

use App\Filament\Resources\ProdukResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use App\Models\Produk;
use Filament\Forms;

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
