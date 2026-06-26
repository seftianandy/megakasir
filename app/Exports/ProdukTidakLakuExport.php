<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use App\Models\PengaturanToko;

class ProdukTidakLakuExport implements FromCollection, WithHeadings, WithStyles, WithCustomStartCell, WithColumnFormatting
{
    protected $data;
    protected $toko;
    protected string $tanggalMulai;
    protected string $tanggalAkhir;
    protected string $namaSupplier;

    public function __construct(array $data, string $tanggalMulai, string $tanggalAkhir, string $namaSupplier = 'Semua Supplier')
    {
        $this->data         = $data;
        $this->tanggalMulai = $tanggalMulai;
        $this->tanggalAkhir = $tanggalAkhir;
        $this->namaSupplier = $namaSupplier;
        $this->toko         = PengaturanToko::query()->first();
    }

    public function collection()
    {
        return collect($this->data)->map(function ($item, $index) {
            $analisa     = $item->analisa ?? ['pesan' => [], 'rekomendasi' => []];
            $pesanText   = implode(' | ', $analisa['pesan'] ?? []);
            $rekomenText = implode(' | ', $analisa['rekomendasi'] ?? []);

            return [
                $index + 1,
                "'" . ($item->kode_produk ?? ''),
                "'" . ($item->barcode ?? '-'),
                $item->nama_produk,
                $item->supplier_name ?? '-',
                (int) $item->stok_saat_ini,
                (float) $item->harga_rata_rata,
                $item->rata_restok_per_kali > 0 ? (int) $item->rata_restok_per_kali : 0,
                $item->jumlah_restok_90_hari > 0 ? (int) $item->jumlah_restok_90_hari : 0,
                'STOP',
                $pesanText,
                $rekomenText,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Produk',
            'Barcode',
            'Nama Produk',
            'Supplier',
            'Stok Saat Ini',
            'Harga Jual',
            'Biasa Restok/Order',
            'Frekuensi Restok (90hr)',
            'Anjuran Restok',
            'Analisa',
            'Rekomendasi',
        ];
    }

    public function startCell(): string
    {
        return 'A6';
    }

    public function styles(Worksheet $sheet)
    {
        $namaToko = $this->toko->nama_toko ?? 'NAMA TOKO';
        $alamat   = $this->toko->alamat ?? '';
        $telepon  = $this->toko->telepon ?? '';
        $email    = $this->toko->email ?? '';
        $kontak   = trim("{$alamat} | Telp: {$telepon} | {$email}", ' |');
        $lastCol  = 'L';

        // KOP
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($namaToko));

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', $kontak);

        $sheet->mergeCells("A3:{$lastCol}3");
        $sheet->setCellValue('A3', 'LAPORAN PRODUK TIDAK LAKU');

        $sheet->mergeCells("A4:{$lastCol}4");
        $sheet->setCellValue('A4',
            'Periode: ' . \Carbon\Carbon::parse($this->tanggalMulai)->translatedFormat('d F Y') .
            ' s/d ' . \Carbon\Carbon::parse($this->tanggalAkhir)->translatedFormat('d F Y') .
            '   |   Supplier: ' . $this->namaSupplier
        );

        // Style KOP
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setSize(10);
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A4')->getFont()->setItalic(true)->setSize(10);
        foreach (['A1', 'A2', 'A3', 'A4'] as $cell) {
            $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Garis pemisah
        $sheet->mergeCells("A5:{$lastCol}5");
        $sheet->getStyle('A5')->getBorders()->getBottom()->setBorderStyle('thin');

        // Header row — merah untuk "tidak laku"
        $sheet->getStyle("A6:{$lastCol}6")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DC2626']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true],
        ]);

        // Data rows — zebra striping merah muda
        $lastRow = $sheet->getHighestRow();
        for ($row = 7; $row <= $lastRow; $row++) {
            $bg = ($row % 2 === 0) ? 'FEE2E2' : 'FFFFFF'; // red-100 / white
            $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
            ]);
            // Kolom anjuran restok (J) — bold merah
            $sheet->getStyle("J{$row}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'DC2626']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            // Wrap text analisa & rekomendasi
            $sheet->getStyle("K{$row}:L{$row}")->getAlignment()->setWrapText(true);
        }

        // Border seluruh tabel
        $sheet->getStyle("A6:{$lastCol}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle('thin');

        // Auto width
        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getColumnDimension('K')->setAutoSize(false)->setWidth(50);
        $sheet->getColumnDimension('L')->setAutoSize(false)->setWidth(50);

        // Freeze header
        $sheet->freezePane('A7');
    }

    public function columnFormats(): array
    {
        return [
            'F' => NumberFormat::FORMAT_NUMBER,
            'G' => NumberFormat::FORMAT_NUMBER,
            'H' => NumberFormat::FORMAT_NUMBER,
            'I' => NumberFormat::FORMAT_NUMBER,
        ];
    }
}
