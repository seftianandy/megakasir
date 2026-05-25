<?php

namespace App\Exports;

use App\Models\Produk;
use App\Models\KategoriProduk;
use App\Models\SatuanProduk;
use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProdukExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new ProdukSheet(),
            new KategoriSheet(),
            new SatuanSheet(),
            new SupplierSheet(),
        ];
    }
}

// Sheet 1: Data Produk
class ProdukSheet implements FromCollection, WithHeadings, WithMapping, WithTitle, WithStyles, WithColumnWidths
{
    public function collection()
    {
        return Produk::with(['kategoriProduk', 'satuanProduk', 'supplier'])->get();
    }

    public function headings(): array
    {
        // ✅ FIX: Header disesuaikan agar mapping benar
        return [
            'ID',
            'Kode Produk',
            'Barcode',
            'Nama Produk',
            'Kategori ID',
            'Nama Kategori',
            'Satuan ID',
            'Nama Satuan',
            'Supplier ID',
            'Nama Supplier',
            'Harga Beli (Rp)',
            'Harga Jual (Rp)',
            'Stok',
            'Stok Minimal',
            'Keterangan',
            'Gambar',
            'Status Aktif',
            'Izinkan Kode Diskon',
            'Tanggal Dibuat',
            'Tanggal Diupdate',
        ];
    }

    public function map($produk): array
    {
        return [
            $produk->id,
            $produk->kode_produk,
            "'".$produk->barcode,
            $produk->nama_produk,
            $produk->kategori_produk_id,
            $produk->kategoriProduk?->nama_kategori ?? '-',
            $produk->satuan_produk_id,
            $produk->satuanProduk?->nama_satuan ?? '-',
            $produk->supplier_id,
            $produk->supplier?->name ?? '-',
            (float) $produk->harga_beli,
            (float) $produk->harga_jual,
            $produk->stok,
            $produk->stok_minimal,
            $produk->keterangan ?? '-',
            $produk->gambar ?? '-',
            $produk->is_active ? 'Ya' : 'Tidak',
            $produk->allow_kode_diskon ? 'Ya' : 'Tidak',
            $produk->created_at?->format('Y-m-d H:i:s'),
            $produk->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    public function title(): string
    {
        return 'Data Produk';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8,   // ID
            'B' => 20,  // Kode Produk
            'C' => 15,  // Barcode
            'D' => 30,  // Nama Produk
            'E' => 12,  // Kategori ID
            'F' => 20,  // Nama Kategori
            'G' => 10,  // Satuan ID
            'H' => 15,  // Nama Satuan
            'I' => 12,  // Supplier ID
            'J' => 25,  // Nama Supplier
            'K' => 15,  // Harga Beli
            'L' => 15,  // Harga Jual
            'M' => 10,  // Stok
            'N' => 12,  // Stok Minimal
            'O' => 30,  // Keterangan
            'P' => 30,  // Gambar
            'Q' => 12,  // Status Aktif
            'R' => 18,  // Izinkan Kode Diskon
            'S' => 20,  // Tanggal Dibuat
            'T' => 20,  // Tanggal Diupdate
        ];
    }
}

// Sheet 2: Referensi Kategori
class KategoriSheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnWidths
{
    public function collection()
    {
        return KategoriProduk::select('id', 'nama_kategori', 'keterangan')
            ->orderBy('nama_kategori')
            ->get();
    }

    public function headings(): array
    {
        return ['ID Kategori', 'Nama Kategori', 'Keterangan'];
    }

    public function title(): string
    {
        return 'Referensi Kategori';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '70AD47']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 15,
            'B' => 30,
            'C' => 40,
        ];
    }
}

// Sheet 3: Referensi Satuan
class SatuanSheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnWidths
{
    public function collection()
    {
        return SatuanProduk::select('id', 'nama_satuan')
            ->orderBy('nama_satuan')
            ->get();
    }

    public function headings(): array
    {
        return ['ID Satuan', 'Nama Satuan'];
    }

    public function title(): string
    {
        return 'Referensi Satuan';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '000000']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFC000']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 15,
            'B' => 30,
        ];
    }
}

// Sheet 4: Referensi Supplier
class SupplierSheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnWidths
{
    public function collection()
    {
        return Supplier::select('id', 'name', 'alamat', 'telepon', 'keterangan')
            ->orderBy('name')
            ->get();
    }

    public function headings(): array
    {
        return ['ID Supplier', 'Nama Supplier', 'Alamat', 'Telepon', 'Keterangan'];
    }

    public function title(): string
    {
        return 'Referensi Supplier';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'ED7D31']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 15,
            'B' => 30,
            'C' => 20,
            'D' => 40,
            'E' => 30,
        ];
    }
}
