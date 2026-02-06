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

class KeuanganExport implements FromCollection, WithHeadings, WithStyles, WithTitle, ShouldAutoSize
{
    protected $data;
    protected $toko;
    protected $startRow = 7; // Baris awal data setelah kop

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
            $rows->push(['', '', '', '', '']);
        }

        // LAPORAN LABA RUGI
        $rows->push(['LAPORAN LABA RUGI', '', '', '', '']);
        $rows->push(['']); // Empty row

        // Pendapatan
        $rows->push(['PENDAPATAN', '', '', '', '']);
        $rows->push(['  Penjualan Tunai', '', '', 'Rp ' . number_format($this->data['ringkasan']['pemasukan_penjualan'], 0, ',', '.'), '']);
        $rows->push(['  Pembayaran Kasbon/Cicilan', '', '', 'Rp ' . number_format($this->data['ringkasan']['pemasukan_kasbon'], 0, ',', '.'), '']);
        $rows->push(['Total Pendapatan', '', '', 'Rp ' . number_format($this->data['ringkasan']['total_pemasukan'], 0, ',', '.'), '']);
        $rows->push(['']); // Empty row

        // HPP
        $hpp = $this->data['ringkasan']['total_pemasukan'] - $this->data['ringkasan']['laba_kotor'];
        $rows->push(['HARGA POKOK PENJUALAN (HPP)', '', '', 'Rp ' . number_format($hpp, 0, ',', '.'), '']);
        $rows->push(['']); // Empty row

        // Laba Kotor
        $rows->push(['LABA KOTOR', '', '', 'Rp ' . number_format($this->data['ringkasan']['laba_kotor'], 0, ',', '.'), '']);
        $rows->push(['']); // Empty row

        // Beban Operasional
        $rows->push(['BEBAN OPERASIONAL', '', '', '', '']);
        $rows->push(['  Pembelian/Restok', '', '', 'Rp ' . number_format($this->data['ringkasan']['pengeluaran_pembelian'], 0, ',', '.'), '']);
        $rows->push(['  Pengeluaran Operasional', '', '', 'Rp ' . number_format($this->data['ringkasan']['pengeluaran_operasional'], 0, ',', '.'), '']);
        $totalBeban = $this->data['ringkasan']['pengeluaran_pembelian'] + $this->data['ringkasan']['pengeluaran_operasional'];
        $rows->push(['Total Beban Operasional', '', '', 'Rp ' . number_format($totalBeban, 0, ',', '.'), '']);
        $rows->push(['']); // Empty row

        // Laba Bersih
        $rows->push(['LABA BERSIH', '', '', 'Rp ' . number_format($this->data['ringkasan']['laba_bersih'], 0, ',', '.'), '']);
        $rows->push(['']); // Empty row
        $rows->push(['']); // Empty row

        // ARUS KAS
        $rows->push(['LAPORAN ARUS KAS', '', '', '', '']);
        $rows->push(['']); // Empty row
        $rows->push(['Total Pemasukan', '', '', 'Rp ' . number_format($this->data['ringkasan']['total_pemasukan'], 0, ',', '.'), '']);
        $rows->push(['Total Pengeluaran', '', '', 'Rp ' . number_format($this->data['ringkasan']['total_pengeluaran'], 0, ',', '.'), '']);
        $rows->push(['Arus Kas Bersih', '', '', 'Rp ' . number_format($this->data['ringkasan']['arus_kas_bersih'], 0, ',', '.'), '']);
        $rows->push(['']); // Empty row
        $rows->push(['']); // Empty row

        // Detail Transaksi Penjualan
        if (isset($this->data['transaksi_penjualan']) && $this->data['transaksi_penjualan']->isNotEmpty()) {
            $rows->push(['DETAIL TRANSAKSI PENJUALAN', '', '', '', '', '', '']);
            $rows->push(['Tanggal', 'Nota', 'Kasir', 'Metode', 'Grand Total', 'Dibayar', 'Status']);

            foreach ($this->data['transaksi_penjualan'] as $trx) {
                $rows->push([
                    \Carbon\Carbon::parse($trx->tanggal_transaksi)->format('d/m/Y H:i'),
                    $trx->nota_transaksi,
                    $trx->user->name,
                    $trx->metodePembayaran->nama_metode ?? '-',
                    'Rp ' . number_format($trx->grand_total, 0, ',', '.'),
                    'Rp ' . number_format($trx->total_bayar, 0, ',', '.'),
                    strtoupper($trx->status_pembayaran),
                ]);
            }
            $rows->push(['']); // Empty row
        }

        // Detail Pembelian
        if (isset($this->data['transaksi_pembelian']) && $this->data['transaksi_pembelian']->isNotEmpty()) {
            $rows->push(['DETAIL PEMBELIAN/RESTOK', '', '', '', '', '', '']);
            $rows->push(['Tanggal', 'Produk', 'Supplier', 'Qty', 'Harga Beli', 'Total', 'User']);

            foreach ($this->data['transaksi_pembelian'] as $pembelian) {
                $rows->push([
                    \Carbon\Carbon::parse($pembelian->tanggal_masuk)->format('d/m/Y H:i'),
                    $pembelian->produk->nama_produk ?? '-',
                    $pembelian->supplier->nama_supplier ?? '-',
                    number_format($pembelian->jumlah),
                    'Rp ' . number_format($pembelian->harga_beli, 0, ',', '.'),
                    'Rp ' . number_format($pembelian->jumlah * $pembelian->harga_beli, 0, ',', '.'),
                    $pembelian->user->name ?? '-',
                ]);
            }
            $rows->push(['']); // Empty row
        }

        // Detail Pengeluaran
        if (isset($this->data['transaksi_pengeluaran']) && $this->data['transaksi_pengeluaran']->isNotEmpty()) {
            $rows->push(['DETAIL PENGELUARAN OPERASIONAL', '', '', '', '']);
            $rows->push(['Tanggal', 'Kategori', 'Keterangan', 'Jumlah', 'User']);

            foreach ($this->data['transaksi_pengeluaran'] as $pengeluaran) {
                $rows->push([
                    \Carbon\Carbon::parse($pengeluaran->tanggal)->format('d/m/Y'),
                    $pengeluaran->kategori->nama ?? '-',
                    $pengeluaran->keterangan,
                    'Rp ' . number_format($pengeluaran->jumlah, 0, ',', '.'),
                    $pengeluaran->user->name ?? '-',
                ]);
            }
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
        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A1', strtoupper($namaToko));

        $sheet->mergeCells('A2:E2');
        $sheet->setCellValue('A2', $kontak);

        $sheet->mergeCells('A3:E3');
        $sheet->setCellValue('A3', 'LAPORAN KEUANGAN');

        $sheet->mergeCells('A4:E4');
        $sheet->setCellValue('A4', 'Periode: ' . ($this->data['periode_label'] ?? '-'));

        // Style KOP
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setSize(10);
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A4')->getFont()->setItalic(true)->setSize(10);

        $sheet->getStyle('A1:A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Garis pemisah
        $sheet->mergeCells('A5:E5');
        $sheet->getStyle('A5')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

        $sheet->getRowDimension(6)->setRowHeight(10);

        // Style untuk section headers
        $styleHeaders = [
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ];

        // Laporan Laba Rugi Header (row 7)
        $sheet->getStyle('A7')->applyFromArray($styleHeaders);
        $sheet->mergeCells('A7:E7');

        // Sub-headers (bold)
        $boldRows = [9, 12, 14, 16, 17, 21, 24, 28]; // PENDAPATAN, Total, HPP, LABA KOTOR, BEBAN, Total Beban, LABA BERSIH, ARUS KAS
        foreach ($boldRows as $row) {
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        }

        // Total rows dengan background
        $totalStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E7E6E6']],
        ];

        foreach ([12, 17, 21, 31] as $row) {
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($totalStyle);
        }

        // Laba Bersih - highlight hijau
        $labaBersih = $this->data['ringkasan']['laba_bersih'] ?? 0;
        $colorLaba = $labaBersih >= 0 ? '00B050' : 'FF0000';

        $sheet->getStyle('A24:E24')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => $colorLaba]],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $labaBersih >= 0 ? 'C6EFCE' : 'FFC7CE']],
        ]);

        // Arus Kas Bersih
        $arusKas = $this->data['ringkasan']['arus_kas_bersih'] ?? 0;
        $colorArusKas = $arusKas >= 0 ? '00B050' : 'FF0000';

        $sheet->getStyle('A31:E31')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => $colorArusKas]],
        ]);

        // Header untuk detail transaksi
        $currentRow = 34; // Perkiraan, sesuaikan dengan data aktual

        // Cari baris header detail
        foreach ($sheet->getRowIterator() as $row) {
            $cellValue = $sheet->getCell('A' . $row->getRowIndex())->getValue();

            if (strpos($cellValue, 'DETAIL TRANSAKSI PENJUALAN') !== false) {
                $headerRow = $row->getRowIndex();
                $sheet->mergeCells("A{$headerRow}:G{$headerRow}");
                $sheet->getStyle("A{$headerRow}")->applyFromArray($styleHeaders);

                $dataHeaderRow = $headerRow + 1;
                $sheet->getStyle("A{$dataHeaderRow}:G{$dataHeaderRow}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '70AD47']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
            }

            if (strpos($cellValue, 'DETAIL PEMBELIAN/RESTOK') !== false) {
                $headerRow = $row->getRowIndex();
                $sheet->mergeCells("A{$headerRow}:G{$headerRow}");
                $sheet->getStyle("A{$headerRow}")->applyFromArray($styleHeaders);

                $dataHeaderRow = $headerRow + 1;
                $sheet->getStyle("A{$dataHeaderRow}:G{$dataHeaderRow}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'FFC000']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
            }

            if (strpos($cellValue, 'DETAIL PENGELUARAN OPERASIONAL') !== false) {
                $headerRow = $row->getRowIndex();
                $sheet->mergeCells("A{$headerRow}:E{$headerRow}");
                $sheet->getStyle("A{$headerRow}")->applyFromArray($styleHeaders);

                $dataHeaderRow = $headerRow + 1;
                $sheet->getStyle("A{$dataHeaderRow}:E{$dataHeaderRow}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'ED7D31']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
            }
        }

        return [];
    }

    public function title(): string
    {
        return 'Laporan Keuangan';
    }
}
