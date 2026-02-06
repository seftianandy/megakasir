<?php

namespace App\Exports;

use App\Models\Produk;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use App\Models\KategoriProduk;
use App\Models\SatuanProduk;
use App\Models\Supplier;
use OpenSpout\Writer\XLSX\Writer;
use OpenSpout\Common\Entity\Row;

class ExportProduk extends Exporter
{
    protected static ?string $model = Produk::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')
                ->label('ID Produk'),

            ExportColumn::make('kode_produk')
                ->label('Kode/SKU'),

            ExportColumn::make('barcode')
                ->label('Barcode'),

            ExportColumn::make('nama_produk')
                ->label('Nama Produk'),

            ExportColumn::make('kategori_produk_id')
                ->label('ID Kategori'),

            ExportColumn::make('kategori_produk_nama')
                ->label('Nama Kategori')
                ->state(fn (Produk $record): ?string => $record->kategoriProduk?->nama_kategori),

            ExportColumn::make('satuan_produk_id')
                ->label('ID Satuan'),

            ExportColumn::make('satuan_produk_nama')
                ->label('Nama Satuan')
                ->state(fn (Produk $record): ?string => $record->satuanProduk?->nama_satuan),

            ExportColumn::make('supplier_id')
                ->label('ID Supplier'),

            ExportColumn::make('supplier_nama')
                ->label('Nama Supplier')
                ->state(fn (Produk $record): ?string => $record->supplier?->name),

            ExportColumn::make('harga_beli')
                ->label('Harga Beli (Modal)')
                ->state(fn (Produk $record): string => number_format($record->harga_beli, 0, ',', '.')),

            ExportColumn::make('harga_jual')
                ->label('Harga Jual')
                ->state(fn (Produk $record): string => number_format($record->harga_jual, 0, ',', '.')),

            ExportColumn::make('stok')
                ->label('Stok'),

            ExportColumn::make('stok_minimal')
                ->label('Stok Minimal'),

            ExportColumn::make('keterangan')
                ->label('Keterangan'),

            ExportColumn::make('is_active')
                ->label('Status Aktif')
                ->state(fn (Produk $record): string => $record->is_active ? 'Ya' : 'Tidak'),

            ExportColumn::make('allow_kode_diskon')
                ->label('Izinkan Kode Diskon')
                ->state(fn (Produk $record): string => $record->allow_kode_diskon ? 'Ya' : 'Tidak'),

            ExportColumn::make('gambar')
                ->label('Path Gambar'),

            ExportColumn::make('created_at')
                ->label('Tanggal Dibuat'),

            ExportColumn::make('updated_at')
                ->label('Tanggal Diupdate'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Export data produk telah selesai. ' . number_format($export->successful_rows) . ' ' . str('baris')->plural($export->successful_rows) . ' berhasil diexport.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('baris')->plural($failedRowsCount) . ' gagal diexport.';
        }

        return $body;
    }

    /**
     * Modifikasi untuk menambahkan sheet referensi
     */
    public static function modifyWriterUsing(Writer $writer): void
    {
        static::addKategoriSheet($writer);
        static::addSatuanSheet($writer);
        static::addSupplierSheet($writer);
    }

    /**
     * Tambahkan sheet referensi kategori produk
     */
    protected static function addKategoriSheet(Writer $writer): void
    {
        $kategoris = KategoriProduk::orderBy('nama_kategori')->get();

        $writer->addNewSheetAndMakeItCurrent();
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Referensi Kategori');

        $writer->addRow(
            \OpenSpout\Common\Entity\Row::fromValues([
                'ID Kategori', 'Nama Kategori', 'Keterangan'
            ])
        );

        foreach ($kategoris as $kategori) {
            $writer->addRow(
                \OpenSpout\Common\Entity\Row::fromValues([
                    $kategori->id,
                    $kategori->nama_kategori,
                    $kategori->keterangan ?? '-',
                ])
            );
        }
    }

    /**
     * Tambahkan sheet referensi satuan produk
     */
    protected static function addSatuanSheet(Writer $writer): void
    {
        $satuans = SatuanProduk::orderBy('nama_satuan')->get();

        $writer->addNewSheetAndMakeItCurrent();
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Referensi Satuan');

        // Header
        $writer->addRow(
            Row::fromValues([
                'ID Satuan',
                'Nama Satuan',
            ])
        );

        // Data
        foreach ($satuans as $satuan) {
            $writer->addRow(
                Row::fromValues([
                    $satuan->id,
                    $satuan->nama_satuan,
                ])
            );
        }
    }

    /**
     * Tambahkan sheet referensi supplier
     */
    protected static function addSupplierSheet(Writer $writer): void
    {
        $suppliers = Supplier::orderBy('name')->get();

        $writer->addNewSheetAndMakeItCurrent();
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Referensi Supplier');

        // Header
        $writer->addRow(
            Row::fromValues([
                'ID Supplier',
                'Nama Supplier',
                'Kontak',
                'Alamat',
            ])
        );

        // Data
        foreach ($suppliers as $supplier) {
            $writer->addRow(
                Row::fromValues([
                    $supplier->id,
                    $supplier->name,
                    $supplier->phone ?? '-',
                    $supplier->address ?? '-',
                ])
            );
        }
    }
}
