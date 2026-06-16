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

class RekapStokMasukExport implements
    FromCollection,
    WithHeadings,
    WithStyles,
    WithTitle,
    WithMapping,
    WithCustomStartCell,
    WithColumnFormatting
{
    protected $stokMasuks;
    protected $filters;
    protected $toko;

    public function __construct($stokMasuks, $filters)
    {
        $this->stokMasuks = $stokMasuks;
        $this->filters = $filters;
        $this->toko = PengaturanToko::first();
    }

    public function collection()
    {
        return $this->stokMasuks;
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        $tanggal = $row->tanggal_masuk 
            ? Carbon::parse($row->tanggal_masuk)->format('d/m/Y')
            : '';

        $nota = $row->notaPembelian?->no_nota ?? '-';
        $supplier = $row->notaPembelian?->supplier?->name ?? $row->produk?->supplier?->name ?? '-';
        $kodeProduk = $row->produk?->kode_produk ?? '-';
        $namaProduk = $row->produk?->nama_produk ?? '-';
        $jumlah = $row->jumlah ?? 0;
        $satuan = $row->satuan?->nama_satuan ?? $row->produk?->satuanProduk?->nama_satuan ?? 'unit';
        $hargaBeli = (float) ($row->harga_beli ?? 0);
        $totalNilai = (float) ($hargaBeli * $jumlah);
        $keterangan = $row->keterangan ?? '';
        $user = $row->user?->name ?? '-';

        return [
            $no,
            $tanggal,
            $nota,
            $supplier,
            $kodeProduk,
            $namaProduk,
            $jumlah,
            $satuan,
            $hargaBeli,
            $totalNilai,
            $keterangan,
            $user
        ];
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal',
            'No. Nota',
            'Supplier',
            'Kode Produk',
            'Nama Produk',
            'Jumlah',
            'Satuan',
            'Harga Beli',
            'Total Nilai',
            'Keterangan',
            'Operator'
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
        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', $namaToko);

        $sheet->mergeCells('A2:L2');
        $sheet->setCellValue('A2', 'LAPORAN REKAP STOK MASUK');

        $periodeText = 'Periode: ';
        if (!empty($this->filters['dari_tanggal']) && !empty($this->filters['sampai_tanggal'])) {
            $periodeText .= $this->filters['dari_tanggal'] . ' s/d ' . $this->filters['sampai_tanggal'];
        } elseif (!empty($this->filters['dari_tanggal'])) {
            $periodeText .= $this->filters['dari_tanggal'] . ' s/d Sekarang';
        } elseif (!empty($this->filters['sampai_tanggal'])) {
            $periodeText .= 's/d ' . $this->filters['sampai_tanggal'];
        } else {
            $periodeText .= 'Semua Periode';
        }
        
        if (!empty($this->filters['supplier_name'])) {
            $periodeText .= ' | Supplier: ' . $this->filters['supplier_name'];
        }

        $sheet->mergeCells('A3:L3');
        $sheet->setCellValue('A3', $periodeText);

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10);
        $sheet->getStyle('A1:A3')->getAlignment()->setHorizontal('center');

        // Garis
        $sheet->mergeCells('A4:L4');
        $sheet->getStyle('A4')->getBorders()->getBottom()->setBorderStyle('thin');

        // Header table
        $sheet->getStyle('A6:L6')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']],
        ]);

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return [];
    }

    public function columnFormats(): array
    {
        return [
            'C' => NumberFormat::FORMAT_TEXT, // No. Nota
            'G' => NumberFormat::FORMAT_NUMBER, // Jumlah
            'I' => NumberFormat::FORMAT_NUMBER, // Harga Beli
            'J' => NumberFormat::FORMAT_NUMBER, // Total Nilai
        ];
    }

    public function title(): string
    {
        return 'Rekap Stok Masuk';
    }
}
