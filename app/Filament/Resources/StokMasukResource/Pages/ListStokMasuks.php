<?php

namespace App\Filament\Resources\StokMasukResource\Pages;

use App\Filament\Resources\StokMasukResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListStokMasuks extends ListRecords
{
    protected static string $resource = StokMasukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('download_rekap')
                ->label('Download Rekap')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->modalHeading('Download Rekap Stok Masuk')
                ->modalSubmitActionLabel('Download Excel')
                ->form([
                    \Filament\Forms\Components\Select::make('supplier_id')
                        ->label('Supplier')
                        ->placeholder('Semua Supplier')
                        ->options(fn () => \App\Models\Supplier::pluck('name', 'id'))
                        ->searchable()
                        ->preload(),
                    \Filament\Forms\Components\Grid::make(2)
                        ->schema([
                           \Filament\Forms\Components\DatePicker::make('dari_tanggal')
                                ->label('Dari Tanggal')
                                ->native(false)
                                ->prefixIcon('heroicon-o-calendar-days'),

                            \Filament\Forms\Components\DatePicker::make('sampai_tanggal')
                                ->label('Sampai Tanggal')
                                ->native(false)
                                ->prefixIcon('heroicon-o-calendar-days'),
                        ]),
                ])
                ->action(function (array $data) {
                    $supplierId = $data['supplier_id'] ?? null;
                    $dariTanggal = $data['dari_tanggal'] ?? null;
                    $sampaiTanggal = $data['sampai_tanggal'] ?? null;

                    $query = \App\Models\StokMasuk::query()
                        ->with(['produk.supplier', 'produk.satuanProduk', 'notaPembelian.supplier', 'satuan', 'user']);

                    if ($supplierId) {
                        $query->where(function ($q) use ($supplierId) {
                            $q->whereHas('notaPembelian', fn ($sub) => $sub->where('supplier_id', $supplierId))
                              ->orWhereHas('produk', fn ($sub) => $sub->where('supplier_id', $supplierId));
                        });
                    }

                    if ($dariTanggal && $sampaiTanggal) {
                        $query->whereBetween('tanggal_masuk', [$dariTanggal, $sampaiTanggal]);
                    } elseif ($dariTanggal) {
                        $query->where('tanggal_masuk', '>=', $dariTanggal);
                    } elseif ($sampaiTanggal) {
                        $query->where('tanggal_masuk', '<=', $sampaiTanggal);
                    }

                    $stokMasuks = $query->orderBy('tanggal_masuk', 'desc')->get();

                    $supplierName = $supplierId ? \App\Models\Supplier::find($supplierId)?->name : null;

                    $filters = [
                        'dari_tanggal' => $dariTanggal ? \Carbon\Carbon::parse($dariTanggal)->format('d/m/Y') : null,
                        'sampai_tanggal' => $sampaiTanggal ? \Carbon\Carbon::parse($sampaiTanggal)->format('d/m/Y') : null,
                        'supplier_name' => $supplierName,
                    ];

                    $filename = 'rekap-stok-masuk-' . now()->format('Y-m-d') . '.xlsx';

                    return \Maatwebsite\Excel\Facades\Excel::download(
                        new \App\Exports\RekapStokMasukExport($stokMasuks, $filters),
                        $filename
                    );
                }),

            Actions\CreateAction::make()
                ->label('Tambah Stok Masuk')
                ->icon('heroicon-o-plus'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            StokMasukResource\Widgets\StokMasukStatsWidget::class,
            // StokMasukResource\Widgets\StokMasukChartWidget::class,
        ];
    }
}
