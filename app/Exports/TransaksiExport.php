<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use App\Models\PengaturanToko;

class TransaksiExport implements FromCollection, WithHeadings, WithStyles, WithCustomStartCell
{
    protected $toko;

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
                $item['satuan'] ?? '-',
                number_format($item['harga'] ?? 0, 0, ',', '.'),
                $item['jumlah'] ?? 0,
                number_format($item['subtotal'] ?? 0, 0, ',', '.'),
                number_format($item['diskon_item'] ?? 0, 0, ',', '.'),
                number_format($item['total_item'] ?? 0, 0, ',', '.'),
                number_format($item['subtotal_transaksi'] ?? 0, 0, ',', '.'),
                number_format($item['total_diskon'] ?? 0, 0, ',', '.'),
                number_format($item['pajak'] ?? 0, 0, ',', '.'),
                number_format($item['grand_total'] ?? 0, 0, ',', '.'),
                number_format($item['total_bayar'] ?? 0, 0, ',', '.'),
                number_format($item['kembalian'] ?? 0, 0, ',', '.'),
                number_format($item['sisa_pembayaran'] ?? 0, 0, ',', '.'),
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
        $keterangan = $this->toko->keterangan ?? '';

        $kontak = trim("{$alamat} | Telp: {$telepon} | {$email}", ' |');

        // ===== KOP LAPORAN =====
        $sheet->mergeCells('A1:U1');
        $sheet->setCellValue('A1', strtoupper($namaToko));

        $sheet->mergeCells('A2:U2');
        $sheet->setCellValue('A2', $kontak);

        $sheet->mergeCells('A3:U3');
        $sheet->setCellValue('A3', 'LAPORAN PENJUALAN HARIAN');

        $sheet->mergeCells('A4:U4');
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
        $sheet->mergeCells('A5:U5');
        $sheet->getStyle('A5')->getBorders()->getBottom()->setBorderStyle('thin');

        // Style untuk header
        $sheet->getStyle('A6:U6')->applyFromArray([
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
        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    public function startCell(): string
    {
        return 'A6'; // Data mulai dari baris 6
    }
}
