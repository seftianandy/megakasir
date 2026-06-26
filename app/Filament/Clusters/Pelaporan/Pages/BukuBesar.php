<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use Filament\Pages\Page;
use Filament\Forms;
use Filament\Notifications\Notification;
use App\Models\Akun;
use App\Services\BukuBesarService;
use App\Filament\Clusters\Pelaporan;
use App\Models\PengaturanToko;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BukuBesar extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;

    protected static string $view = 'filament.clusters.pelaporan.pages.buku-besar';
    protected static ?string $cluster = Pelaporan::class;
    protected static ?string $navigationLabel = 'Buku Besar';
    protected static ?string $navigationIcon = 'heroicon-o-book-open';
    protected static ?int $navigationSort = 8;

    public ?int $akun_id = null;
    public ?string $tanggal_awal = null;
    public ?string $tanggal_akhir = null;

    public array $rows = [];
    public float $saldoAwal = 0;
    public ?Akun $selectedAkun = null;
    public array $summary = [
        'saldo_awal' => 0,
        'total_debit' => 0,
        'total_kredit' => 0,
        'saldo_akhir' => 0,
    ];

    public function mount(): void
    {
        $this->tanggal_awal = now()->startOfMonth()->toDateString();
        $this->tanggal_akhir = now()->toDateString();
    }

    protected function getFormSchema(): array
    {
        return [
            Forms\Components\Grid::make(3)
                ->schema([
                    Forms\Components\Select::make('akun_id')
                        ->label('Pilih Akun')
                        ->options(function () {
                            return Akun::orderBy('kode')
                                ->get()
                                ->mapWithKeys(function ($akun) {
                                    return [$akun->id => "[{$akun->kode}] {$akun->nama}"];
                                });
                        })
                        ->searchable()
                        ->required()
                        ->reactive()
                        ->placeholder('-- Pilih Akun --'),

                    Forms\Components\DatePicker::make('tanggal_awal')
                        ->label('Tanggal Awal')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->required()
                        ->maxDate(fn () => $this->tanggal_akhir),

                    Forms\Components\DatePicker::make('tanggal_akhir')
                        ->label('Tanggal Akhir')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->required()
                        ->minDate(fn () => $this->tanggal_awal),
                ]),
        ];
    }

    public function generate()
    {
        $this->validate([
            'akun_id' => 'required|exists:akuns,id',
            'tanggal_awal' => 'required|date',
            'tanggal_akhir' => 'required|date|after_or_equal:tanggal_awal',
        ]);

        $this->selectedAkun = Akun::findOrFail($this->akun_id);

        $bukuBesarService = app(BukuBesarService::class);

        $result = $bukuBesarService->bukuBesarAkun(
            $this->selectedAkun,
            $this->tanggal_awal,
            $this->tanggal_akhir
        );

        $this->rows = $result['rows'];
        $this->saldoAwal = $result['saldo_awal'];

        // Hitung summary
        $this->calculateSummary();

        if (empty($this->rows)) {
            Notification::make()
                ->title('Tidak ada data')
                ->body('Tidak ada transaksi untuk periode yang dipilih.')
                ->warning()
                ->send();
        } else {
            Notification::make()
                ->title('Data berhasil ditampilkan')
                ->success()
                ->send();
        }
    }

    protected function calculateSummary(): void
    {
        $this->summary['saldo_awal'] = $this->saldoAwal;
        $this->summary['total_debit'] = array_sum(array_column($this->rows, 'debit'));
        $this->summary['total_kredit'] = array_sum(array_column($this->rows, 'kredit'));

        // Saldo akhir = baris terakhir, atau saldo awal jika tidak ada mutasi
        $this->summary['saldo_akhir'] = empty($this->rows)
            ? $this->saldoAwal
            : end($this->rows)['saldo'];
    }

    public function downloadExcel()
    {
        if (empty($this->rows)) {
            Notification::make()
                ->title('Tidak ada data untuk diexport')
                ->warning()
                ->send();
            return;
        }

        $profil = PengaturanToko::first();
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set column widths
        $sheet->getColumnDimension('A')->setWidth(15);
        $sheet->getColumnDimension('B')->setWidth(50);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(18);
        $sheet->getColumnDimension('E')->setWidth(18);

        $row = 1;

        // === HEADER KOP ===
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", strtoupper($profil->nama_toko ?? 'NAMA TOKO'));
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", $profil->alamat ?? 'Alamat Toko');
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $sheet->mergeCells("A{$row}:E{$row}");
        $contactInfo = ($profil->email ?? 'Email Toko') . ' | Telp: ' . ($profil->telepon ?? '-');
        $sheet->setCellValue("A{$row}", $contactInfo);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $row++; // Empty row

        // === JUDUL LAPORAN ===
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", 'BUKU BESAR');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $sheet->mergeCells("A{$row}:E{$row}");
        $periode = 'Per Tanggal: ' . \Carbon\Carbon::parse($this->tanggal_awal)->format('d F Y') .
                   ' s/d ' . \Carbon\Carbon::parse($this->tanggal_akhir)->format('d F Y');
        $sheet->setCellValue("A{$row}", $periode);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $row++; // Empty row

        // === INFO AKUN ===
        $sheet->setCellValue("A{$row}", 'Kode Akun:');
        $sheet->setCellValue("B{$row}", $this->selectedAkun->kode);
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $row++;

        $sheet->setCellValue("A{$row}", 'Nama Akun:');
        $sheet->setCellValue("B{$row}", $this->selectedAkun->nama);
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $row++;

        $sheet->setCellValue("A{$row}", 'Tipe Akun:');
        $sheet->setCellValue("B{$row}", ucfirst($this->selectedAkun->tipe));
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $row++;

        $row++; // Empty row

        // === TABLE HEADER ===
        $headerRow = $row;
        $headers = ['Tanggal', 'Keterangan', 'Debit (Rp)', 'Kredit (Rp)', 'Saldo (Rp)'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue("{$col}{$row}", $header);
            $col++;
        }

        // Style header
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4']
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ]
        ]);
        $row++;

        // === SALDO AWAL ROW ===
        $sheet->setCellValue("A{$row}", '');
        $sheet->setCellValue("B{$row}", 'Saldo Awal');
        $sheet->setCellValue("E{$row}", $this->summary['saldo_awal']);
        $sheet->getStyle("B{$row}")->getFont()->setItalic(true);
        $sheet->getStyle("E{$row}")->getFont()->setBold(true);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ]
        ]);
        $row++;

        // === DATA ROWS ===
        $startDataRow = $row;
        foreach ($this->rows as $data) {
            $sheet->setCellValue("A{$row}", \Carbon\Carbon::parse($data['tanggal'])->format('d/m/Y'));
            $sheet->setCellValue("B{$row}", $data['keterangan']);
            $sheet->setCellValue("C{$row}", $data['debit']);
            $sheet->setCellValue("D{$row}", $data['kredit']);
            $sheet->setCellValue("E{$row}", $data['saldo']);

            // Format number
            $sheet->getStyle("C{$row}:E{$row}")->getNumberFormat()
                ->setFormatCode('#,##0');
            $sheet->getStyle("C{$row}:E{$row}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            // Border
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN]
                ]
            ]);

            $row++;
        }

        $row++; // Empty row

        // === SUMMARY ===
        $sheet->setCellValue("B{$row}", 'TOTAL DEBIT:');
        $sheet->setCellValue("C{$row}", $this->summary['total_debit']);
        $sheet->getStyle("B{$row}:C{$row}")->getFont()->setBold(true);
        $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $row++;

        $sheet->setCellValue("B{$row}", 'TOTAL KREDIT:');
        $sheet->setCellValue("D{$row}", $this->summary['total_kredit']);
        $sheet->getStyle("B{$row}:D{$row}")->getFont()->setBold(true);
        $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $row++;

        $sheet->setCellValue("B{$row}", 'SALDO AKHIR:');
        $sheet->setCellValue("E{$row}", $this->summary['saldo_akhir']);
        $sheet->getStyle("B{$row}:E{$row}")->getFont()->setBold(true);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("B{$row}:E{$row}")->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E7E6E6']
            ]
        ]);

        // Generate file
        $fileName = 'Buku_Besar_' . str_replace(['[', ']', ' '], '_', $this->selectedAkun->kode) . '_' .
                    \Carbon\Carbon::parse($this->tanggal_awal)->format('Ymd') . '-' .
                    \Carbon\Carbon::parse($this->tanggal_akhir)->format('Ymd') . '.xlsx';

        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'buku_besar_');
        $writer->save($tempFile);

        return response()->download($tempFile, $fileName)->deleteFileAfterSend(true);
    }

    public function downloadPdf()
    {
        if (empty($this->rows)) {
            Notification::make()
                ->title('Tidak ada data untuk diexport')
                ->warning()
                ->send();
            return;
        }

        return redirect()->route('export.buku-besar.pdf', [
            'akun_id' => $this->akun_id,
            'tanggal_awal' => $this->tanggal_awal,
            'tanggal_akhir' => $this->tanggal_akhir,
        ]);
    }

    public function resetForm()
    {
        $this->reset(['akun_id', 'rows', 'saldoAwal', 'selectedAkun', 'summary']);
        $this->tanggal_awal = now()->startOfMonth()->toDateString();
        $this->tanggal_akhir = now()->toDateString();
    }
}
