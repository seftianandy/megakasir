<?php

namespace App\Exports;

use App\Models\Produk;
use App\Models\KategoriProduk;
use App\Models\SatuanProduk;
use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ProdukExportWithReference implements WithMultipleSheets
{
    /**
     * @return array
     */
    public function sheets(): array
    {
        return [
            'Data Produk' => new ProdukSheet(),
            'Referensi Kategori' => new KategoriProdukSheet(),
            'Referensi Satuan' => new SatuanProdukSheet(),
            'Referensi Supplier' => new SupplierSheet(),
        ];
    }
}

// Sheet untuk Data Produk
class ProdukSheet implements
    \Maatwebsite\Excel\Concerns\FromCollection,
    \Maatwebsite\Excel\Concerns\WithHeadings,
    \Maatwebsite\Excel\Concerns\WithMapping,
    \Maatwebsite\Excel\Concerns\WithStyles,
    \Maatwebsite\Excel\Concerns\WithColumnWidths,
    \Maatwebsite\Excel\Concerns\ShouldAutoSize,
    \Maatwebsite\Excel\Concerns\WithTitle
{
    public function collection()
    {
        return Produk::with(['kategoriProduk', 'satuanProduk', 'supplier'])
            ->withTrashed()
            ->get();
    }

    public function headings(): array
    {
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
            'Status Stok',
            'Keterangan',
            'Gambar',
            'Aktif (Ya/Tidak)',
            'Izinkan Kode Diskon (Ya/Tidak)',
            'Dibuat Pada',
            'Diupdate Pada',
            'Dihapus Pada',
        ];
    }

    public function map($produk): array
    {
        $statusStok = 'Aman';
        if ($produk->stok === 0) {
            $statusStok = 'Stok Habis';
        } elseif ($produk->stok <= $produk->stok_minimal) {
            $statusStok = 'Warning: Stok Minimal';
        }

        return [
            $produk->id,
            $produk->kode_produk ? $produk->kode_produk : null,
            $produk->barcode ? "'".$produk->barcode : null,
            $produk->nama_produk,
            $produk->kategori_produk_id,
            $produk->kategoriProduk->nama_kategori ?? '-',
            $produk->satuan_produk_id,
            $produk->satuanProduk->nama_satuan ?? '-',
            $produk->supplier_id,
            $produk->supplier->name ?? '-',
            (float) $produk->harga_beli,
            (float) $produk->harga_jual,
            $produk->stok,
            $produk->stok_minimal,
            $statusStok,
            $produk->keterangan,
            $produk->gambar,
            $produk->is_active ? 'Ya' : 'Tidak',
            $produk->allow_kode_diskon ? 'Ya' : 'Tidak',
            $produk->created_at ? $produk->created_at->format('Y-m-d H:i:s') : '-',
            $produk->updated_at ? $produk->updated_at->format('Y-m-d H:i:s') : '-',
            $produk->deleted_at ? $produk->deleted_at->format('Y-m-d H:i:s') : '-',
        ];
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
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
            'B' => 18,  // Kode Produk
            'C' => 18,  // Barcode
            'D' => 30,  // Nama Produk
            'E' => 12,  // Kategori ID
            'F' => 20,  // Nama Kategori
            'G' => 12,  // Satuan ID
            'H' => 15,  // Nama Satuan
            'I' => 12,  // Supplier ID
            'J' => 25,  // Nama Supplier
            'K' => 15,  // Harga Beli
            'L' => 15,  // Harga Jual
            'M' => 10,  // Stok
            'N' => 15,  // Stok Minimal
            'O' => 20,  // Status Stok
            'P' => 25,  // Keterangan
            'Q' => 25,  // Gambar
            'R' => 18,  // Aktif
            'S' => 20,  // Izinkan Kode Diskon
        ];
    }

    public function title(): string
    {
        return 'Data Produk';
    }
}

// Sheet untuk Referensi Kategori Produk
class KategoriProdukSheet implements
    \Maatwebsite\Excel\Concerns\FromCollection,
    \Maatwebsite\Excel\Concerns\WithHeadings,
    \Maatwebsite\Excel\Concerns\WithMapping,
    \Maatwebsite\Excel\Concerns\WithStyles,
    \Maatwebsite\Excel\Concerns\WithTitle
{
    public function collection()
    {
        return KategoriProduk::all();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nama Kategori',
            'Keterangan',
        ];
    }

    public function map($kategori): array
    {
        return [
            $kategori->id,
            $kategori->nama_kategori,
            $kategori->keterangan ?? '-',
        ];
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '70AD47'],
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    public function title(): string
    {
        return 'Referensi Kategori';
    }
}

// Sheet untuk Referensi Satuan Produk
class SatuanProdukSheet implements
    \Maatwebsite\Excel\Concerns\FromCollection,
    \Maatwebsite\Excel\Concerns\WithHeadings,
    \Maatwebsite\Excel\Concerns\WithMapping,
    \Maatwebsite\Excel\Concerns\WithStyles,
    \Maatwebsite\Excel\Concerns\WithTitle
{
    public function collection()
    {
        return SatuanProduk::all();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nama Satuan',
            'Keterangan',
        ];
    }

    public function map($satuan): array
    {
        return [
            $satuan->id,
            $satuan->nama_satuan,
            $satuan->keterangan ?? '-',
        ];
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFC000'],
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    public function title(): string
    {
        return 'Referensi Satuan';
    }
}

// Sheet untuk Referensi Supplier
class SupplierSheet implements
    \Maatwebsite\Excel\Concerns\FromCollection,
    \Maatwebsite\Excel\Concerns\WithHeadings,
    \Maatwebsite\Excel\Concerns\WithMapping,
    \Maatwebsite\Excel\Concerns\WithStyles,
    \Maatwebsite\Excel\Concerns\WithTitle
{
    public function collection()
    {
        return Supplier::all();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nama Supplier',
            'Alamat',
            'No. Telepon',
            'Email',
        ];
    }

    public function map($supplier): array
    {
        return [
            $supplier->id,
            $supplier->name,
            $supplier->alamat ?? '-',
            $supplier->telepon ?? '-',
            $supplier->email ?? '-',
        ];
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'ED7D31'],
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    public function title(): string
    {
        return 'Referensi Supplier';
    }
}
