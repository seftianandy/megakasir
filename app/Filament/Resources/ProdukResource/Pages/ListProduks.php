<?php

namespace App\Filament\Resources\ProdukResource\Pages;

use App\Filament\Resources\ProdukResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Widgets\DetailProduk;
use Filament\Pages\Actions\Action;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Produk;
use Illuminate\Support\Facades\View;

class ListProduks extends ListRecords
{
    protected static string $resource = ProdukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_barcode')
                ->label('Download Semua Barcode')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->action(function () {
                    $produks = Produk::whereNotNull('barcode')->get();

                    $pdf = Pdf::loadView('exports.barcode-pdf', [
                        'produks' => $produks,
                    ])->setPaper('a4');

                    return response()->streamDownload(
                        fn () => print($pdf->output()),
                        'barcode-produk.pdf'
                    );
                }),
            Actions\CreateAction::make()
                ->label('Tambah Produk Baru'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ProdukResource\Widgets\DetailProdukWidget::class,
        ];
    }
}
