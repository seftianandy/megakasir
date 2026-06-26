<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use App\Models\PengaturanToko;

class StokProdukExport implements FromCollection, WithHeadings, WithStyles, WithCustomStartCell, WithColumnFormatting
{
    protected $data;

    protected $toko;

    public function __construct($data)
    {
        $this->data = $data;

        $this->toko = PengaturanToko::query()->first();
    }

    public function collection()
    {
        if ($this->data['tab'] === 'stok_tersedia') {
            return collect($this->data['stok_tersedia'])->map(function ($produk, $index) {
                $nilaiStok = $produk->stok * $produk->harga_beli;
                $statusStok = $produk->stok == 0 ? 'HABIS' :
                             ($produk->stok < $produk->stok_minimum ? 'MENIPIS' : 'AMAN');

                return [
                    $index + 1,
                    "'" . $produk->kode_produk,
                    "'" . ($produk->barcode ?? '-'),
                    $produk->nama_produk,
                    $produk->kategoriProduk->nama_kategori ?? '-',
                    $produk->stok,
                    $produk->stok_minimum,
                    (float) $produk->harga_beli,
                    (float) $nilaiStok,
                    $statusStok,
                ];
            });
        } else {
            return collect($this->data['mutasi_stok'])->map(function ($mutasi, $index) {
                return [
                    $index + 1,
                    \Carbon\Carbon::parse($mutasi['tanggal'])->format('d/m/Y H:i'),
                    $mutasi['jenis'],
                    $mutasi['kode_produk'],
                    "'" . ($mutasi['barcode'] ?? '-'),
                    $mutasi['produk'],
                    $mutasi['jumlah'],
                    $mutasi['satuan'],
                    $mutasi['keterangan'],
                    $mutasi['user'],
                ];
            });
        }
    }

    public function headings(): array
    {
        if ($this->data['tab'] === 'stok_tersedia') {
            return [
                '#',
                'Kode',
                'Barcode',
                'Nama Produk',
                'Kategori',
                'Stok',
                'Min. Stok',
                'Harga Beli',
                'Nilai Stok',
                'Status',
            ];
        } else {
            return [
                '#',
                'Tanggal',
                'Jenis',
                'Kode',
                'Barcode',
                'Produk',
                'Jumlah',
                'Satuan',
                'Keterangan',
                'User',
            ];
        }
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
        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', strtoupper($namaToko));

        $sheet->mergeCells('A2:J2');
        $sheet->setCellValue('A2', $kontak);

        $sheet->mergeCells('A3:J3');
        $sheet->setCellValue('A3', 'LAPORAN STOK PRODUK');

        $sheet->mergeCells('A4:J4');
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
        $sheet->mergeCells('A5:J5');
        $sheet->getStyle('A5')->getBorders()->getBottom()->setBorderStyle('thin');

        // Style untuk header
        $sheet->getStyle('A6:J6')->applyFromArray([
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
        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    public function startCell(): string
    {
        return 'A6'; // Data mulai dari baris 6
    }

    public function columnFormats(): array
    {
        if ($this->data['tab'] === 'stok_tersedia') {
            return [
                'F' => NumberFormat::FORMAT_NUMBER,
                'G' => NumberFormat::FORMAT_NUMBER,
                'H' => NumberFormat::FORMAT_NUMBER,
                'I' => NumberFormat::FORMAT_NUMBER,
            ];
        }

        return [];
    }
}
