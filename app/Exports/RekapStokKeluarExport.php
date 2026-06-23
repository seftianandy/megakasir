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

class RekapStokKeluarExport implements
    FromCollection,
    WithHeadings,
    WithStyles,
    WithTitle,
    WithMapping,
    WithCustomStartCell,
    WithColumnFormatting
{
    protected $stokKeluars;
    protected $filters;
    protected $toko;

    public function __construct($stokKeluars, $filters)
    {
        $this->stokKeluars = $stokKeluars;
        $this->filters = $filters;
        $this->toko = PengaturanToko::first();
    }

    public function collection()
    {
        return $this->stokKeluars;
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        $tanggal = $row->tanggal_keluar
            ? Carbon::parse($row->tanggal_keluar)->format('d/m/Y')
            : '';

        $kategori = $row->kategori_keluar ?? '-';
        $produk = $row->produk;
        $kodeProduk = $produk?->kode_produk ?? '-';
        $namaProduk = $produk?->nama_produk ?? '-';
        $supplier = $produk?->supplier?->name ?? '-';
        $jumlah = (int) ($row->jumlah ?? 0);
        $jumlahFormat = $this->formatJumlah($produk, $jumlah);
        $hargaBeli = (float) ($row->harga_beli ?? 0);
        $totalKerugian = (float) ($hargaBeli * $jumlah);
        $keterangan = $row->keterangan ?? '';

        return [
            $no,
            $tanggal,
            $kategori,
            $kodeProduk,
            $namaProduk,
            $supplier,
            $jumlah,
            $jumlahFormat,
            $hargaBeli,
            $totalKerugian,
            $keterangan,
        ];
    }

    /**
     * Format jumlah (satuan terkecil) menjadi format konversi pack+pcs jika produk punya multi-satuan.
     */
    protected function formatJumlah($produk, int $jumlah): string
    {
        if (!$produk) {
            return number_format($jumlah, 0, ',', '.') . ' unit';
        }

        if ($produk->has_harga_eceran && $produk->hargaEceranAktif) {
            $he = $produk->hargaEceranAktif;
            $jumlahPerPaket = (int) $he->jumlah_per_paket;

            if ($jumlahPerPaket > 0) {
                $converted = $produk->konversiDariSatuanTerkecil($jumlah, $he->satuan_paket_id);
                return $converted['display'] ?? (number_format($jumlah, 0, ',', '.') . ' ' . ($he->satuanEceran?->nama_satuan ?? 'pcs'));
            }

            return number_format($jumlah, 0, ',', '.') . ' ' . ($he->satuanEceran?->nama_satuan ?? 'pcs');
        }

        $satuanNama = $produk->satuanProduk?->nama_satuan ?? 'unit';
        return number_format($jumlah, 0, ',', '.') . ' ' . $satuanNama;
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal',
            'Kategori',
            'Kode Produk',
            'Nama Produk',
            'Supplier',
            'Jumlah (Satuan Terkecil)',
            'Format Jumlah',
            'Harga Beli',
            'Total Kerugian',
            'Keterangan',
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
        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', $namaToko);

        $sheet->mergeCells('A2:K2');
        $sheet->setCellValue('A2', 'LAPORAN REKAP STOK KELUAR');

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

        if (!empty($this->filters['kategori_label'])) {
            $periodeText .= ' | Kategori: ' . $this->filters['kategori_label'];
        }
        if (!empty($this->filters['supplier_name'])) {
            $periodeText .= ' | Supplier: ' . $this->filters['supplier_name'];
        }

        $sheet->mergeCells('A3:K3');
        $sheet->setCellValue('A3', $periodeText);

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10);
        $sheet->getStyle('A1:A3')->getAlignment()->setHorizontal('center');

        // Garis
        $sheet->mergeCells('A4:K4');
        $sheet->getStyle('A4')->getBorders()->getBottom()->setBorderStyle('thin');

        // Header table
        $sheet->getStyle('A6:K6')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']],
        ]);

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return [];
    }

    public function columnFormats(): array
    {
        return [
            'G' => NumberFormat::FORMAT_NUMBER, // Jumlah (satuan terkecil)
            'I' => NumberFormat::FORMAT_NUMBER, // Harga Beli
            'J' => NumberFormat::FORMAT_NUMBER, // Total Kerugian
        ];
    }

    public function title(): string
    {
        return 'Rekap Stok Keluar';
    }
}
