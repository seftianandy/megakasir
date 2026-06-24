<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use App\Models\PengaturanToko;

class StokPenyesuaianExport implements FromCollection, WithHeadings, WithStyles, WithTitle, WithMapping, WithColumnFormatting, WithCustomStartCell
{
    protected $penyesuaians;
    protected $toko;

    public function __construct($penyesuaians)
    {
        $this->penyesuaians = $penyesuaians;
        $this->toko = PengaturanToko::query()->first();
    }

    public function collection()
    {
        return $this->penyesuaians;
    }

    public function map($penyesuaian): array
    {
        $statusSelisih = '';
        if ($penyesuaian->selisih > 0) {
            $statusSelisih = 'KELEBIHAN';
        } elseif ($penyesuaian->selisih < 0) {
            $statusSelisih = 'KEKURANGAN';
        } else {
            $statusSelisih = 'SESUAI';
        }

        $produk = $penyesuaian->produk;
        $prefix = $penyesuaian->selisih > 0 ? '+' : ($penyesuaian->selisih < 0 ? '-' : '');

        return [
            $penyesuaian->opnameStok->nomor_opname ?? '-',
            $penyesuaian->opnameStok->deskripsi ?? '-',
            \Carbon\Carbon::parse($penyesuaian->tanggal_penyesuaian)->format('d/m/Y'),
            "'" . ($penyesuaian->produk->kode_produk ?? '-'), // Akan diformat sebagai text
            $penyesuaian->produk->nama_produk ?? '-',
            $penyesuaian->produk->kategoriProduk->nama_kategori ?? '-',
            $produk ? $produk->formatJumlahTerkecil((int) $penyesuaian->stok_sistem) : $penyesuaian->stok_sistem,
            $produk ? $produk->formatJumlahTerkecil((int) $penyesuaian->stok_fisik) : $penyesuaian->stok_fisik,
            $prefix . ($produk ? $produk->formatJumlahTerkecil(abs((int) $penyesuaian->selisih)) : abs($penyesuaian->selisih)),
            $statusSelisih,
            $penyesuaian->keterangan ?? '-',
            $penyesuaian->user->name ?? '-',
            \Carbon\Carbon::parse($penyesuaian->created_at)->format('d/m/Y H:i'),
        ];
    }

    public function headings(): array
    {
        return [
            'Nomor Opname',
            'Deskripsi',
            'Tanggal Penyesuaian',
            'Kode Produk',
            'Nama Produk',
            'Kategori',
            'Stok Sistem',
            'Stok Fisik',
            'Selisih',
            'Status',
            'Keterangan',
            'User',
            'Waktu Input',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'D' => NumberFormat::FORMAT_TEXT, // Kolom D (Kode Produk) sebagai TEXT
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
        $sheet->mergeCells('A1:M1');
        $sheet->setCellValue('A1', strtoupper($namaToko));

        $sheet->mergeCells('A2:M2');
        $sheet->setCellValue('A2', $kontak);

        $sheet->mergeCells('A3:M3');
        $sheet->setCellValue('A3', 'LAPORAN STOK OPNAME');

        $sheet->mergeCells('A4:M4');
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
        $sheet->mergeCells('A5:M5');
        $sheet->getStyle('A5')->getBorders()->getBottom()->setBorderStyle('thin');

        // Style untuk header
        $sheet->getStyle('A6:M6')->applyFromArray([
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
        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Set kolom Kode Produk sebagai text (tambahan untuk memastikan)
        $lastRow = $this->penyesuaians->count() + 6;
        $sheet->getStyle('D7:D' . $lastRow)
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_TEXT);

        // Warna untuk baris dengan kelebihan (hijau)
        $rowNumber = 7; // Mulai dari baris data pertama
        foreach ($this->penyesuaians as $penyesuaian) {
            if ($penyesuaian->selisih > 0) {
                $sheet->getStyle("A{$rowNumber}:M{$rowNumber}")->applyFromArray([
                    'fill' => [
                        'fillType' => 'solid',
                        'startColor' => ['rgb' => 'E2EFDA'],
                    ],
                ]);
            } elseif ($penyesuaian->selisih < 0) {
                $sheet->getStyle("A{$rowNumber}:M{$rowNumber}")->applyFromArray([
                    'fill' => [
                        'fillType' => 'solid',
                        'startColor' => ['rgb' => 'FCE4D6'],
                    ],
                ]);
            }
            $rowNumber++;
        }

        // Tambah summary di bawah
        $lastRow = $rowNumber + 1;
        $sheet->setCellValue("A{$lastRow}", 'RINGKASAN');
        $sheet->getStyle("A{$lastRow}")->getFont()->setBold(true);

        $totalKelebihan = $this->penyesuaians->where('selisih', '>', 0)->count();
        $totalKekurangan = $this->penyesuaians->where('selisih', '<', 0)->count();
        $totalSesuai = $this->penyesuaians->where('selisih', '=', 0)->count();

        $sheet->setCellValue("A" . ($lastRow + 1), "Total Penyesuaian: {$this->penyesuaians->count()}");
        $sheet->setCellValue("A" . ($lastRow + 2), "Kelebihan: {$totalKelebihan}");
        $sheet->setCellValue("A" . ($lastRow + 3), "Kekurangan: {$totalKekurangan}");
        $sheet->setCellValue("A" . ($lastRow + 4), "Sesuai: {$totalSesuai}");

        return [];
    }

    public function title(): string
    {
        return 'Laporan Stok Opname';
    }

    public function startCell(): string
    {
        return 'A6';
    }
}
