<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use App\Models\PengaturanToko;

class ProdukJarangTerjualExport implements FromCollection, WithHeadings, WithStyles, WithCustomStartCell, WithColumnFormatting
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
            $analisa    = $item->analisa ?? ['pesan' => [], 'rekomendasi' => []];
            $pesanText  = implode(' | ', $analisa['pesan'] ?? []);
            $rekomenText = implode(' | ', $analisa['rekomendasi'] ?? []);

            return [
                $index + 1,
                "'" . ($item->kode_produk ?? ''),
                "'" . ($item->barcode ?? '-'),
                $item->nama_produk,
                $item->supplier_name ?? '-',
                (int) $item->total_qty,
                (int) $item->jumlah_transaksi,
                (float) $item->rata_jual_per_hari,
                (int) $item->proyeksi_jual_30_hari,
                (int) $item->stok_saat_ini,
                $item->rata_restok_per_kali > 0 ? (int) $item->rata_restok_per_kali : '-',
                $item->batas_aman_restok > 0 ? (int) $item->batas_aman_restok : '-',
                $item->perkiraan_habis_days !== null ? (int) $item->perkiraan_habis_days . ' hari' : '-',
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
            'Terjual (Periode)',
            'Jumlah Transaksi',
            'Rata-rata/Hari',
            'Proyeksi 30 Hari',
            'Stok Saat Ini',
            'Biasa Restok/Order',
            'Anjuran Restok',
            'Est. Stok Habis',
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
        $lastCol  = 'O';
        $range    = "A1:{$lastCol}";

        // KOP
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($namaToko));

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', $kontak);

        $sheet->mergeCells("A3:{$lastCol}3");
        $sheet->setCellValue('A3', 'LAPORAN PRODUK JARANG TERJUAL');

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

        // Header row — warna amber/orange untuk identitas "jarang terjual"
        $sheet->getStyle("A6:{$lastCol}6")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D97706']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true],
        ]);

        // Data rows — zebra striping
        $lastRow = $sheet->getHighestRow();
        for ($row = 7; $row <= $lastRow; $row++) {
            $bg = ($row % 2 === 0) ? 'FEF3C7' : 'FFFFFF'; // amber-50 / white
            $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
            ]);
            // Wrap text untuk kolom analisa & rekomendasi
            $sheet->getStyle("N{$row}:O{$row}")->getAlignment()->setWrapText(true);
        }

        // Border seluruh tabel
        $sheet->getStyle("A6:{$lastCol}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle('thin');

        // Auto width
        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Kolom analisa & rekomendasi: lebar fixed agar tidak terlalu lebar
        $sheet->getColumnDimension('N')->setAutoSize(false)->setWidth(50);
        $sheet->getColumnDimension('O')->setAutoSize(false)->setWidth(50);

        // Freeze header
        $sheet->freezePane('A7');
    }

    public function columnFormats(): array
    {
        return [
            'F' => NumberFormat::FORMAT_NUMBER,
            'G' => NumberFormat::FORMAT_NUMBER,
            'H' => NumberFormat::FORMAT_NUMBER_00,
            'I' => NumberFormat::FORMAT_NUMBER,
            'J' => NumberFormat::FORMAT_NUMBER,
        ];
    }
}
