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
use Carbon\Carbon;

class RekapKadaluarsaProdukExport implements
    FromCollection,
    WithHeadings,
    WithStyles,
    WithTitle,
    WithMapping,
    WithCustomStartCell,
    WithColumnFormatting
{
    protected $items;
    protected $filters;
    protected $toko;

    public function __construct($items, $filters)
    {
        $this->items = $items;
        $this->filters = $filters;
        $this->toko = PengaturanToko::first();
    }

    public function collection()
    {
        return $this->items;
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        return [
            $no,
            $row['kode'],
            $row['produk'],
            $row['supplier'],
            $row['no_nota'],
            $row['tanggal'] ? Carbon::parse($row['tanggal'])->format('d/m/Y') : '-',
            $row['sisa_stok'],
            $row['status'],
        ];
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Produk',
            'Nama Produk',
            'Supplier',
            'No. Nota',
            'Tgl Kadaluarsa',
            'Sisa Stok',
            'Status',
        ];
    }

    public function startCell(): string
    {
        return 'A6';
    }

    public function styles(Worksheet $sheet)
    {
        $namaToko = strtoupper($this->toko->nama_toko ?? 'NAMA TOKO');

        // ===== KOP =====
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', $namaToko);

        $sheet->mergeCells('A2:H2');
        $sheet->setCellValue('A2', 'LAPORAN KADALUARSA PRODUK');

        $filterText = match ($this->filters['filter'] ?? 'semua') {
            'mendekati' => 'Mendekati Kadaluarsa (≤ 30 hari)',
            'sudah'     => 'Sudah Kadaluarsa',
            default     => 'Semua',
        };

        $sheet->mergeCells('A3:H3');
        $sheet->setCellValue('A3', 'Filter: ' . $filterText . ' | Dicetak: ' . ($this->filters['tanggal'] ?? now()->format('d/m/Y H:i')));

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10);
        $sheet->getStyle('A1:A3')->getAlignment()->setHorizontal('center');

        // Garis
        $sheet->mergeCells('A4:H4');
        $sheet->getStyle('A4')->getBorders()->getBottom()->setBorderStyle('thin');

        // Header table
        $sheet->getStyle('A6:H6')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']],
        ]);

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return [];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT, // Kode Produk
        ];
    }

    public function title(): string
    {
        return 'Kadaluarsa Produk';
    }
}
