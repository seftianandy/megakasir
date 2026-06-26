<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use App\Models\PengaturanToko;

class TransaksiExport implements FromCollection, WithHeadings, WithStyles, WithCustomStartCell, WithColumnFormatting
{
    protected $toko;

    /** Kolom terakhir (data 22 kolom: A..V) */
    protected string $lastCol = 'V';

    public function __construct(public $data)
    {
        $this->toko = PengaturanToko::query()->first();
    }

    public function collection()
    {
        return collect($this->data)->map(function ($item) {
            return [
                $item['nota'] ?? '-',
                $item['tanggal'] ?? '-',
                $item['kasir'] ?? '-',
                $item['pelanggan'] ?? 'Umum',
                $item['item'] ?? '-',
                "'" . ($item['barcode'] ?? '-'),
                $item['satuan'] ?? '-',
                (float) ($item['harga'] ?? 0),
                $item['jumlah'] ?? 0,
                (float) ($item['subtotal'] ?? 0),
                (float) ($item['diskon_item'] ?? 0),
                (float) ($item['total_item'] ?? 0),
                (float) ($item['subtotal_transaksi'] ?? 0),
                (float) ($item['total_diskon'] ?? 0),
                (float) ($item['pajak'] ?? 0),
                (float) ($item['grand_total'] ?? 0),
                (float) ($item['total_bayar'] ?? 0),
                (float) ($item['kembalian'] ?? 0),
                (float) ($item['sisa_pembayaran'] ?? 0),
                $item['status_pembayaran'] ?? '-',
                $item['status_transaksi'] ?? 'Normal',
                $item['metode_pembayaran'] ?? '-',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Nota',
            'Tanggal',
            'Kasir',
            'Pelanggan',
            'Item',
            'Barcode',
            'Satuan',
            'Harga',
            'Jumlah',
            'Subtotal Item',
            'Diskon Item',
            'Total Item',
            'Subtotal Transaksi',
            'Total Diskon',
            'Pajak (PPN)',
            'Grand Total',
            'Total Bayar',
            'Kembalian',
            'Sisa Pembayaran',
            'Status Pembayaran',
            'Status Transaksi',
            'Metode Pembayaran',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $namaToko = $this->toko->nama_toko ?? 'NAMA TOKO';
        $alamat   = $this->toko->alamat ?? '';
        $telepon  = $this->toko->telepon ?? '';
        $email    = $this->toko->email ?? '';

        $kontak = trim("{$alamat} | Telp: {$telepon} | {$email}", ' |');
        $lastCol = $this->lastCol;

        // ===== KOP LAPORAN =====
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($namaToko));

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', $kontak);

        $sheet->mergeCells("A3:{$lastCol}3");
        $sheet->setCellValue('A3', 'LAPORAN PENJUALAN HARIAN');

        $sheet->mergeCells("A4:{$lastCol}4");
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
        $sheet->mergeCells("A5:{$lastCol}5");
        $sheet->getStyle('A5')->getBorders()->getBottom()->setBorderStyle('thin');

        // Style untuk header
        $sheet->getStyle("A6:{$lastCol}6")->applyFromArray([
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
        foreach (range('A', $lastCol) as $col) {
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
            'A' => NumberFormat::FORMAT_TEXT,   // Nota
            'F' => NumberFormat::FORMAT_TEXT,   // Barcode
            'H' => NumberFormat::FORMAT_NUMBER,
            'I' => NumberFormat::FORMAT_NUMBER,
            'J' => NumberFormat::FORMAT_NUMBER,
            'K' => NumberFormat::FORMAT_NUMBER,
            'L' => NumberFormat::FORMAT_NUMBER,
            'M' => NumberFormat::FORMAT_NUMBER,
            'N' => NumberFormat::FORMAT_NUMBER,
            'O' => NumberFormat::FORMAT_NUMBER,
            'P' => NumberFormat::FORMAT_NUMBER,
            'Q' => NumberFormat::FORMAT_NUMBER,
            'R' => NumberFormat::FORMAT_NUMBER,
            'S' => NumberFormat::FORMAT_NUMBER,
        ];
    }
}
