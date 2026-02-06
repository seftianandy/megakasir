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

class NeracaExport implements FromCollection, WithHeadings, WithStyles, WithTitle, ShouldAutoSize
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
            $rows->push(['', '', '', '']);
        }

        // AKTIVA (ASET) & PASSIVA Header
        $rows->push(['AKTIVA (ASET)', '', 'PASSIVA (KEWAJIBAN & MODAL)', '']);
        $rows->push(['', '', '', '']);

        // Aktiva Lancar & Kewajiban
        $rows->push(['Aktiva Lancar', '', 'Kewajiban', '']);
        $rows->push(['  Kas', 'Rp ' . number_format($this->data['aktiva']['kas'], 0, ',', '.'), '  Utang Dagang', 'Rp ' . number_format($this->data['passiva']['utang'], 0, ',', '.')]);
        $rows->push(['  Piutang Dagang', 'Rp ' . number_format($this->data['aktiva']['piutang'], 0, ',', '.'), '', '']);
        $rows->push(['  Persediaan Barang', 'Rp ' . number_format($this->data['aktiva']['persediaan_barang'], 0, ',', '.'), 'Total Kewajiban', 'Rp ' . number_format($this->data['passiva']['total_kewajiban'], 0, ',', '.')]);
        $rows->push(['Total Aktiva Lancar', 'Rp ' . number_format($this->data['aktiva']['total_aktiva_lancar'], 0, ',', '.'), '', '']);
        $rows->push(['']); // Empty row

        // Aktiva Tetap & Modal
        $rows->push(['Aktiva Tetap', '', 'Modal/Ekuitas', '']);
        $rows->push(['  Peralatan & Aset Tetap', 'Rp ' . number_format($this->data['aktiva']['aktiva_tetap'], 0, ',', '.'), '  Modal Awal', 'Rp ' . number_format($this->data['passiva']['modal_awal'], 0, ',', '.')]);
        $rows->push(['', '', '  Laba Ditahan', 'Rp ' . number_format($this->data['passiva']['laba_ditahan'], 0, ',', '.')]);

        if ($this->data['passiva']['penarikan_modal'] > 0) {
            $rows->push(['', '', '  Penarikan Modal', '-Rp ' . number_format($this->data['passiva']['penarikan_modal'], 0, ',', '.')]);
        }

        $rows->push(['', '', 'Total Modal', 'Rp ' . number_format($this->data['passiva']['total_modal'], 0, ',', '.')]);
        $rows->push(['']); // Empty row

        // Total
        $rows->push(['TOTAL AKTIVA', 'Rp ' . number_format($this->data['aktiva']['total_aktiva'], 0, ',', '.'), 'TOTAL PASSIVA', 'Rp ' . number_format($this->data['passiva']['total_passiva'], 0, ',', '.')]);
        $rows->push(['']); // Empty row

        // Status Balance
        if ($this->data['neraca_balance']) {
            $rows->push(['STATUS: NERACA SEIMBANG (BALANCE)', '', '', '']);
        } else {
            $rows->push(['STATUS: NERACA TIDAK SEIMBANG', '', '', '']);
            $rows->push(['Selisih: Rp ' . number_format(abs($this->data['selisih']), 0, ',', '.'), '', '', '']);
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
        $sheet->mergeCells('A1:D1');
        $sheet->setCellValue('A1', strtoupper($namaToko));

        $sheet->mergeCells('A2:D2');
        $sheet->setCellValue('A2', $kontak);

        $sheet->mergeCells('A3:D3');
        $sheet->setCellValue('A3', 'LAPORAN NERACA (BALANCE SHEET)');

        $sheet->mergeCells('A4:D4');
        $sheet->setCellValue(
            'A4',
            'Per Tanggal: ' . \Carbon\Carbon::parse($this->data['tanggal'])->format('d F Y')
        );

        // Style KOP
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setSize(10);
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A4')->getFont()->setItalic(true)->setSize(10);

        $sheet->getStyle('A1:A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Garis pemisah
        $sheet->mergeCells('A5:D5');
        $sheet->getStyle('A5')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

        $sheet->getRowDimension(6)->setRowHeight(10);

        // Header Aktiva & Passiva (row 7)
        $sheet->getStyle('A7:D7')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Sub-headers
        $sheet->getStyle('A9')->getFont()->setBold(true);
        $sheet->getStyle('C9')->getFont()->setBold(true);
        $sheet->getStyle('A15')->getFont()->setBold(true);
        $sheet->getStyle('C15')->getFont()->setBold(true);

        // Total rows dengan background
        $totalStyle = [
            'font' => ['bold' => true, 'size' => 11],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E7E6E6']],
        ];

        $sheet->getStyle('A13:B13')->applyFromArray($totalStyle); // Total Aktiva Lancar
        $sheet->getStyle('C12:D12')->applyFromArray($totalStyle); // Total Kewajiban
        $sheet->getStyle('C19:D19')->applyFromArray($totalStyle); // Total Modal

        // TOTAL AKTIVA & PASSIVA dengan warna berbeda
        $sheet->getStyle('A21:D21')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '70AD47']],
        ]);

        // Status Balance
        $statusRow = $this->data['neraca_balance'] ? 23 : 23;
        $statusColor = $this->data['neraca_balance'] ? '00B050' : 'FF0000';
        $statusBg = $this->data['neraca_balance'] ? 'C6EFCE' : 'FFC7CE';

        $sheet->mergeCells("A{$statusRow}:D{$statusRow}");
        $sheet->getStyle("A{$statusRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => $statusColor]],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $statusBg]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        if (!$this->data['neraca_balance']) {
            $sheet->mergeCells('A24:D24');
            $sheet->getStyle('A24')->getFont()->setBold(true)->getColor()->setRGB('FF0000');
            $sheet->getStyle('A24')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return [];
    }

    public function title(): string
    {
        return 'Laporan Neraca';
    }
}
