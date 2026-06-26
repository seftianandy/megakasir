<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use App\Models\PengaturanToko;

class ProdukTerlarisExport implements FromCollection, WithHeadings, WithStyles, WithCustomStartCell, WithColumnFormatting
{
    protected $data;

    protected $toko;

    public function __construct($data)
    {
        $this->data = $data;

        $this->toko = PengaturanToko::query()->first();
    }

    public function collection()
    {
        return collect($this->data['produk_terlaris'])->map(function ($item, $index) {
            return [
                $index + 1,
                "'" . $item->kode_produk,
                "'" . ($item->barcode ?? '-'),
                $item->nama_produk,
                $item->jumlah_transaksi,
                $item->total_qty,
                (float) $item->harga_rata_rata,
                (float) $item->total_omzet,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Rank',
            'Kode Produk',
            'Barcode',
            'Nama Produk',
            'Jumlah Transaksi',
            'Total Qty Terjual',
            'Harga Rata-rata',
            'Total Omzet',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $namaToko = $this->toko->nama_toko ?? 'NAMA TOKO';
        $alamat   = $this->toko->alamat ?? '';
        $telepon  = $this->toko->telepon ?? '';
        $email    = $this->toko->email ?? '';
        $keterangan = $this->toko->keterangan ?? '';

        $kontak = trim("{$alamat} | Telp: {$telepon} | {$email}", ' |');

        // ===== KOP LAPORAN =====
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', strtoupper($namaToko));

        $sheet->mergeCells('A2:H2');
        $sheet->setCellValue('A2', $kontak);

        $sheet->mergeCells('A3:H3');
        $sheet->setCellValue('A3', 'LAPORAN PENJUALAN PRODUK TERLARIS');

        $sheet->mergeCells('A4:H4');
        $sheet->setCellValue(
            'A4',
            'Periode: ' . now()->translatedFormat('F Y')
        );

        // Style KOP
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setSize(10);
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A4')->getFont()->setItalic(true)->setSize(10);

        $sheet->getStyle('A1:A4')->getAlignment()->setHorizontal('center');

        // Garis pemisah
        $sheet->mergeCells('A5:H5');
        $sheet->getStyle('A5')->getBorders()->getBottom()->setBorderStyle('thin');

        // Style untuk header
        $sheet->getStyle('A6:H6')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => 'solid',
                'startColor' => ['rgb' => '4472C4'],
            ],
        ]);

        // Auto width untuk semua kolom
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    public function startCell(): string
    {
        return 'A6'; // Data mulai dari baris 6
    }

    public function columnFormats(): array
    {
        return [
            'E' => NumberFormat::FORMAT_NUMBER,
            'F' => NumberFormat::FORMAT_NUMBER,
            'G' => NumberFormat::FORMAT_NUMBER,
            'H' => NumberFormat::FORMAT_NUMBER,
        ];
    }
}
