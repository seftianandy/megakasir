<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class KeuntunganExport implements FromCollection, WithHeadings, WithStyles, WithTitle, ShouldAutoSize
{
    protected $data;
    protected $toko;

    public function __construct($data, $toko = null)
    {
        $this->data = $data;
        $this->toko = $toko;
    }

    public function collection()
    {
        $rows = collect();

        // Kosongkan 6 baris untuk KOP
        for ($i = 0; $i < 6; $i++) {
            $rows->push(['', '', '', '', '', '', '']);
        }

        // Ringkasan
        $rows->push(['RINGKASAN', '', '', '', '', '', '']);
        $rows->push(['Total Transaksi', $this->data['ringkasan']['total_transaksi'], '', '', '', '', '']);
        $rows->push(['Total Penjualan', 'Rp ' . number_format($this->data['ringkasan']['total_penjualan'], 0, ',', '.'), '', '', '', '', '']);
        $rows->push(['Total HPP', 'Rp ' . number_format($this->data['ringkasan']['total_hpp'], 0, ',', '.'), '', '', '', '', '']);
        $rows->push(['Total Laba Kotor', 'Rp ' . number_format($this->data['ringkasan']['total_laba_kotor'], 0, ',', '.'), '', '', '', '', '']);
        $rows->push(['Margin Rata-rata', number_format($this->data['ringkasan']['margin_rata_rata'], 2) . '%', '', '', '', '', '']);
        $rows->push(['']); // Empty row

        // Header detail per produk
        $rows->push([
            'Kode Produk',
            'Nama Produk',
            'Qty Terjual',
            'Total Penjualan',
            'Total HPP',
            'Laba Kotor',
            'Margin (%)',
        ]);

        // Detail per produk
        foreach ($this->data['keuntungan_per_produk'] as $item) {
            $rows->push([
                "'" . $item['kode_produk'],
                $item['nama_produk'],
                $item['total_qty'],
                'Rp ' . number_format($item['total_penjualan'], 0, ',', '.'),
                'Rp ' . number_format($item['total_hpp'], 0, ',', '.'),
                'Rp ' . number_format($item['laba_kotor'], 0, ',', '.'),
                number_format($item['margin_rata'], 2) . '%',
            ]);
        }

        return $rows;
    }

    public function headings(): array
    {
        return [];
    }

    public function styles(Worksheet $sheet)
    {
        $namaToko = $this->toko->nama_toko ?? 'NAMA TOKO';
        $alamat   = $this->toko->alamat ?? '';
        $telepon  = $this->toko->telepon ?? '';
        $email    = $this->toko->email ?? '';

        $kontak = trim("{$alamat} | Telp: {$telepon} | {$email}", ' |');

        // ===== KOP LAPORAN =====
        $sheet->mergeCells('A1:G1');
        $sheet->setCellValue('A1', strtoupper($namaToko));

        $sheet->mergeCells('A2:G2');
        $sheet->setCellValue('A2', $kontak);

        $sheet->mergeCells('A3:G3');
        $sheet->setCellValue('A3', 'LAPORAN KEUNTUNGAN');

        $sheet->mergeCells('A4:G4');
        $sheet->setCellValue(
            'A4',
            'Periode: ' . $this->data['tanggal_mulai'] . ' s/d ' . $this->data['tanggal_akhir']
        );

        // Style KOP
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setSize(10);
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A4')->getFont()->setItalic(true)->setSize(10);

        $sheet->getStyle('A1:A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Garis pemisah
        $sheet->mergeCells('A5:G5');
        $sheet->getStyle('A5')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

        $sheet->getRowDimension(6)->setRowHeight(10);

        // Ringkasan Header (row 7)
        $sheet->mergeCells('A7:G7');
        $sheet->getStyle('A7')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']],
        ]);

        // Ringkasan data
        foreach ([8, 9, 10, 11, 12] as $row) {
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        }

        // Total Laba Kotor highlight
        $labaKotor = $this->data['ringkasan']['total_laba_kotor'] ?? 0;
        $colorLaba = $labaKotor >= 0 ? '00B050' : 'FF0000';
        $bgLaba = $labaKotor >= 0 ? 'C6EFCE' : 'FFC7CE';

        $sheet->getStyle('A11:B11')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => $colorLaba]],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $bgLaba]],
        ]);

        // Header table detail (row 14)
        $sheet->getStyle('A14:G14')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '70AD47']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Border untuk data table
        $lastRow = 14 + count($this->data['keuntungan_per_produk']);
        $sheet->getStyle("A14:G{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return [];
    }

    public function title(): string
    {
        return 'Laporan Keuntungan';
    }
}
