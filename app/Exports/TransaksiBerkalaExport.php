<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\{
    FromCollection,
    WithHeadings,
    WithStyles,
    WithTitle,
    WithMapping,
    WithCustomStartCell,
    WithColumnFormatting
};
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use App\Models\PengaturanToko;

class TransaksiBerkalaExport implements
    FromCollection,
    WithHeadings,
    WithStyles,
    WithTitle,
    WithMapping,
    WithCustomStartCell,
    WithColumnFormatting
{
    protected $data;
    protected $toko;
    protected $rows;

    public function __construct($data)
    {
        $this->data = $data;
        $this->toko = PengaturanToko::first();
        $this->rows = $this->flattenTransaksi();
    }

    /** 🔹 Flatten transaksi + detail */
    protected function flattenTransaksi()
    {
        $rows = collect();

        foreach ($this->data['transaksis'] as $trx) {
            foreach ($trx->detailTransaksi as $i => $item) {
                $rows->push([
                    'tanggal' => $i === 0 ? $trx->created_at : null,
                    'nota' => $i === 0 ? $trx->nota_transaksi : null,
                    'kasir' => $i === 0 ? $trx->user->name ?? '-' : null,
                    'pelanggan' => $i === 0 ? $trx->pelanggan->nama_pelanggan ?? 'Umum' : null,
                    'produk' => $item->nama_produk_display,
                    'barcode' => $item->barcode ?? $item->produk?->barcode ?? '-',
                    'qty' => $item->qty_real . ' ' . $item->nama_satuan,
                    'harga' => $item->harga_satuan,
                    'subtotal' => $i === 0 ? $trx->subtotal : null,
                    'diskon' => $i === 0 ? $trx->total_diskon : null,
                    'pajak' => $i === 0 ? $trx->nilai_pajak : null,
                    'grand_total' => $i === 0 ? $trx->grand_total : null,
                    'status_bayar' => $i === 0 ? strtoupper($trx->status_pembayaran) : null,
                    'status_trx' => $i === 0 ? strtoupper($trx->status_transaksi ?? 'NORMAL') : null,
                ]);
            }
        }

        return $rows;
    }

    public function collection()
    {
        return $this->rows;
    }

    public function map($row): array
    {
        return [
            $row['tanggal']
                ? \Carbon\Carbon::parse($row['tanggal'])->format('d/m/Y H:i')
                : '',
            $row['nota'] ?? '',
            $row['kasir'] ?? '',
            $row['pelanggan'] ?? '',
            $row['produk'],
            "'" . ($row['barcode'] ?? '-'),
            $row['qty'],
            (float) ($row['harga'] ?? 0),
            (float) ($row['subtotal'] ?? 0),
            (float) ($row['diskon'] ?? 0),
            (float) ($row['pajak'] ?? 0),
            (float) ($row['grand_total'] ?? 0),
            $row['status_bayar'] ?? '',
            $row['status_trx'] ?? '',
        ];
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'Nota',
            'Kasir',
            'Pelanggan',
            'Produk',
            'Barcode',
            'Qty',
            'Harga',
            'Subtotal',
            'Diskon',
            'Pajak',
            'Grand Total',
            'Status Bayar',
            'Status Transaksi',
        ];
    }

    public function startCell(): string
    {
        return 'A6'; // Header di baris 6, data di baris 7
    }

    public function styles(Worksheet $sheet)
    {
        $namaToko = strtoupper($this->toko->nama_toko ?? 'NAMA TOKO');

        // ===== KOP =====
        $sheet->mergeCells('A1:N1');
        $sheet->setCellValue('A1', $namaToko);

        $sheet->mergeCells('A2:N2');
        $sheet->setCellValue('A2', 'LAPORAN PENJUALAN BERKALA');

        $sheet->mergeCells('A3:N3');
        $sheet->setCellValue(
            'A3',
            'Periode: ' . $this->data['tanggal_mulai'] . ' s/d ' . $this->data['tanggal_akhir']
        );

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10);
        $sheet->getStyle('A1:A3')->getAlignment()->setHorizontal('center');

        // Garis
        $sheet->mergeCells('A4:N4');
        $sheet->getStyle('A4')->getBorders()->getBottom()->setBorderStyle('thin');

        // Header table
        $sheet->getStyle('A6:N6')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']],
        ]);

        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return [];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT, // Nota
            'F' => NumberFormat::FORMAT_TEXT, // Barcode
            'H' => NumberFormat::FORMAT_NUMBER,
            'I' => NumberFormat::FORMAT_NUMBER,
            'J' => NumberFormat::FORMAT_NUMBER,
            'K' => NumberFormat::FORMAT_NUMBER,
            'L' => NumberFormat::FORMAT_NUMBER,
        ];
    }

    public function title(): string
    {
        return 'Laporan Penjualan';
    }
}
