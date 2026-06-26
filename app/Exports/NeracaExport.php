<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * Neraca Komparatif (comparative balance sheet) — report form.
 * Menampilkan posisi keuangan pada dua tanggal: awal dan akhir periode.
 */
class NeracaExport implements FromCollection, WithHeadings, WithStyles, WithTitle, ShouldAutoSize, WithColumnFormatting
{
    protected $data;
    protected $toko;

    /** @var array|null memoized layout */
    protected $layout = null;

    public function __construct($data, $toko = null)
    {
        $this->data = $data;
        $this->toko = $toko;
    }

    /**
     * Bangun baris + catat nomor baris penting untuk styling. Memoized agar
     * collection() & styles() konsisten apapun urutan pemanggilannya.
     */
    protected function build(): array
    {
        if ($this->layout !== null) {
            return $this->layout;
        }

        $awal = $this->data['awal'];
        $akhir = $this->data['akhir'];

        // Laba ditahan murni (akun 302) tanpa laba berjalan, agar tidak dobel.
        $ldMurniAwal = $awal['laba_ditahan'] - $awal['laba_berjalan'];
        $ldMurniAkhir = $akhir['laba_ditahan'] - $akhir['laba_berjalan'];

        $rows = collect();
        $mark = [];
        $n = 0;
        $push = function (array $row) use (&$rows, &$n) {
            $rows->push($row);
            return ++$n; // nomor baris (1-based) baris yang baru saja ditambahkan
        };

        // ===== KOP (6 baris) =====
        for ($i = 0; $i < 6; $i++) {
            $push(['', '', '']);
        }

        // ===== Header kolom =====
        $labelMulai = 'Per ' . \Carbon\Carbon::parse($this->data['tanggal_mulai'])->format('d/m/Y');
        $labelAkhir = 'Per ' . \Carbon\Carbon::parse($this->data['tanggal_akhir'])->format('d/m/Y');
        $mark['header'] = $push(['URAIAN', $labelMulai, $labelAkhir]);

        // ===== ASET =====
        $mark['aset'] = $push(['ASET', '', '']);
        $push(['  Aset Lancar', '', '']);
        $push(['    Kas', (float) $awal['kas'], (float) $akhir['kas']]);
        $push(['    Piutang Dagang', (float) $awal['piutang'], (float) $akhir['piutang']]);
        $push(['    Persediaan Barang', (float) $awal['persediaan_barang'], (float) $akhir['persediaan_barang']]);
        $mark['totalLancar'] = $push(['  Total Aset Lancar', (float) $awal['total_aktiva_lancar'], (float) $akhir['total_aktiva_lancar']]);
        $push(['  Aset Tetap', '', '']);
        $push(['    Peralatan & Aset Tetap', (float) $awal['aktiva_tetap'], (float) $akhir['aktiva_tetap']]);
        $mark['totalAset'] = $push(['TOTAL ASET', (float) $awal['total_aktiva'], (float) $akhir['total_aktiva']]);

        $push(['', '', '']);

        // ===== LIABILITAS & EKUITAS =====
        $mark['liabEkuitas'] = $push(['LIABILITAS & EKUITAS', '', '']);
        $push(['  Liabilitas', '', '']);
        $push(['    Utang Dagang', (float) $awal['utang'], (float) $akhir['utang']]);
        $mark['totalLiab'] = $push(['  Total Liabilitas', (float) $awal['total_kewajiban'], (float) $akhir['total_kewajiban']]);
        $push(['  Ekuitas', '', '']);
        $push(['    Modal Pemilik', (float) $awal['modal_awal'], (float) $akhir['modal_awal']]);
        $push(['    Laba Ditahan', (float) $ldMurniAwal, (float) $ldMurniAkhir]);
        $push(['    Laba Tahun Berjalan', (float) $awal['laba_berjalan'], (float) $akhir['laba_berjalan']]);

        if (($awal['penarikan_modal'] ?? 0) > 0 || ($akhir['penarikan_modal'] ?? 0) > 0) {
            $push(['    Penarikan Modal', -1 * abs((float) $awal['penarikan_modal']), -1 * abs((float) $akhir['penarikan_modal'])]);
        }

        $mark['totalEkuitas'] = $push(['  Total Ekuitas', (float) $awal['total_modal'], (float) $akhir['total_modal']]);
        $mark['totalPassiva'] = $push(['TOTAL LIABILITAS & EKUITAS', (float) $awal['total_passiva'], (float) $akhir['total_passiva']]);

        $push(['', '', '']);

        // ===== Status keseimbangan (per tanggal akhir) =====
        if ($this->data['neraca_balance']) {
            $mark['status'] = $push(['STATUS: NERACA SEIMBANG (BALANCE)', '', '']);
        } else {
            $mark['status'] = $push(['STATUS: NERACA TIDAK SEIMBANG', '', '']);
            $mark['selisih'] = $push(['Selisih (Aset − Liabilitas & Ekuitas)', (float) abs($this->data['selisih']), '']);
        }

        $this->layout = ['rows' => $rows, 'mark' => $mark];

        return $this->layout;
    }

    public function collection()
    {
        return $this->build()['rows'];
    }

    public function headings(): array
    {
        return [];
    }

    public function columnFormats(): array
    {
        return [
            'B' => '#,##0;[Red]-#,##0',
            'C' => '#,##0;[Red]-#,##0',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $mark = $this->build()['mark'];

        $namaToko = $this->toko->nama_toko ?? 'NAMA TOKO';
        $alamat   = $this->toko->alamat ?? '';
        $telepon  = $this->toko->telepon ?? '';
        $email    = $this->toko->email ?? '';

        $kontak = trim("{$alamat} | Telp: {$telepon} | {$email}", ' |');

        // ===== KOP LAPORAN =====
        $sheet->mergeCells('A1:C1');
        $sheet->setCellValue('A1', strtoupper($namaToko));

        $sheet->mergeCells('A2:C2');
        $sheet->setCellValue('A2', $kontak);

        $sheet->mergeCells('A3:C3');
        $sheet->setCellValue('A3', 'LAPORAN NERACA (NERACA KOMPARATIF)');

        $sheet->mergeCells('A4:C4');
        $sheet->setCellValue(
            'A4',
            'Periode: ' . \Carbon\Carbon::parse($this->data['tanggal_mulai'])->format('d F Y')
                . ' s/d ' . \Carbon\Carbon::parse($this->data['tanggal_akhir'])->format('d F Y')
        );

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setSize(10);
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A4')->getFont()->setItalic(true)->setSize(10);
        $sheet->getStyle('A1:A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A5:C5');
        $sheet->getStyle('A5')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getRowDimension(6)->setRowHeight(8);

        // ===== Header kolom =====
        $h = $mark['header'];
        $sheet->getStyle("A{$h}:C{$h}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // ===== Judul seksi besar =====
        foreach (['aset', 'liabEkuitas'] as $key) {
            $r = $mark[$key];
            $sheet->getStyle("A{$r}:C{$r}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 12],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'DDEBF7']],
            ]);
        }

        // ===== Subtotal =====
        $subtotalStyle = [
            'font' => ['bold' => true, 'size' => 11],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E7E6E6']],
        ];
        foreach (['totalLancar', 'totalLiab', 'totalEkuitas'] as $key) {
            $r = $mark[$key];
            $sheet->getStyle("A{$r}:C{$r}")->applyFromArray($subtotalStyle);
        }

        // ===== Total besar (ASET & PASSIVA) =====
        foreach (['totalAset', 'totalPassiva'] as $key) {
            $r = $mark[$key];
            $sheet->getStyle("A{$r}:C{$r}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '70AD47']],
            ]);
        }

        // ===== Status =====
        $s = $mark['status'];
        $statusColor = $this->data['neraca_balance'] ? '00B050' : 'FF0000';
        $statusBg = $this->data['neraca_balance'] ? 'C6EFCE' : 'FFC7CE';
        $sheet->mergeCells("A{$s}:C{$s}");
        $sheet->getStyle("A{$s}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => $statusColor]],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $statusBg]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Angka rata kanan
        $last = $sheet->getHighestRow();
        $sheet->getStyle("B{$h}:C{$last}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        return [];
    }

    public function title(): string
    {
        return 'Neraca Komparatif';
    }
}
