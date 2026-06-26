<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use Filament\Pages\Page;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use App\Models\TutupBuku;
use App\Services\TutupBukuService;
use App\Filament\Clusters\Pelaporan;
use App\Models\PengaturanToko;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TutupBukuPage extends Page implements HasTable, Forms\Contracts\HasForms
{
    use InteractsWithTable;
    use Forms\Concerns\InteractsWithForms;

    protected static string $view = 'filament.clusters.pelaporan.pages.tutup-buku-page';
    protected static ?string $cluster = Pelaporan::class;
    protected static ?string $navigationLabel = 'Tutup Buku';
    protected static ?string $navigationIcon = 'heroicon-o-lock-closed';
    protected static ?int $navigationSort = 10;
    protected static ?string $title = 'Tutup Buku Bulanan';

    public ?string $periode = null;
    public ?string $metode = 'perorangan';
    public ?string $tanggal_awal = null;
    public ?string $tanggal_akhir = null;
    public ?string $catatan = null;

    public array $preview = [];
    public bool $showPreview = false;
    public bool $showForm = true;

    public function mount(): void
    {
        // Default ke bulan lalu
        $lastMonth = now()->subMonth();
        $this->periode = $lastMonth->format('Y-m');
        $this->tanggal_awal = $lastMonth->startOfMonth()->toDateString();
        $this->tanggal_akhir = $lastMonth->endOfMonth()->toDateString();
    }

    protected function getFormSchema(): array
    {
        return [
            Forms\Components\Grid::make(2)
                ->schema([
                    Forms\Components\Select::make('periode')
                        ->label('Pilih Periode')
                        ->options(function () {
                            $options = [];
                            $start = now()->subMonths(12);

                            for ($i = 0; $i < 13; $i++) {
                                $date = $start->copy()->addMonths($i);
                                $value = $date->format('Y-m');

                                // Check if already closed
                                $isClosed = TutupBuku::isPeriodeClosed($value);
                                $label = $date->locale('id')->isoFormat('MMMM YYYY');

                                if ($isClosed) {
                                    $label .= ' (Sudah Ditutup)';
                                }

                                $options[$value] = $label;
                            }

                            return $options;
                        })
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set) {
                            if ($state) {
                                $date = Carbon::createFromFormat('Y-m', $state);
                                $set('tanggal_awal', $date->startOfMonth()->toDateString());
                                $set('tanggal_akhir', $date->endOfMonth()->toDateString());
                            }
                        })
                        ->searchable()
                        ->placeholder('-- Pilih Periode --'),

                    Forms\Components\Placeholder::make('info')
                        ->label('Informasi')
                        ->content(fn () => $this->periode
                            ? 'Periode: ' . Carbon::createFromFormat('Y-m', $this->periode)->locale('id')->isoFormat('MMMM YYYY')
                            : 'Pilih periode terlebih dahulu'
                        ),
                ]),

            Forms\Components\Grid::make(2)
                ->schema([
                    Forms\Components\DatePicker::make('tanggal_awal')
                        ->label('Tanggal Awal Periode')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->required()
                        ->disabled(),

                    Forms\Components\DatePicker::make('tanggal_akhir')
                        ->label('Tanggal Akhir Periode')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->required()
                        ->disabled(),
                ]),

            Forms\Components\Select::make('metode')
                ->label('Metode Jurnal Penutup')
                ->options([
                    'perorangan' => 'Perorangan / UMKM — laba/rugi ditutup ke Modal Pemilik',
                    'badan_usaha' => 'Badan Usaha (PT/CV) — laba/rugi diakumulasi ke Laba Ditahan',
                ])
                ->default('perorangan')
                ->required()
                ->native(false)
                ->helperText('Tentukan ke mana saldo laba/rugi dipindahkan setelah akun pendapatan & beban ditutup melalui Ikhtisar Laba Rugi.')
                ->columnSpanFull(),

            Forms\Components\Textarea::make('catatan')
                ->label('Catatan (Opsional)')
                ->rows(3)
                ->placeholder('Tambahkan catatan jika diperlukan...')
                ->columnSpanFull(),
        ];
    }

    public function generatePreview()
    {
        $this->validate([
            'periode' => 'required',
            'tanggal_awal' => 'required|date',
            'tanggal_akhir' => 'required|date|after_or_equal:tanggal_awal',
        ]);

        // Validasi periode sudah ditutup
        if (TutupBuku::isPeriodeClosed($this->periode)) {
            Notification::make()
                ->title('Periode sudah ditutup!')
                ->body("Periode {$this->periode} sudah pernah ditutup buku sebelumnya.")
                ->danger()
                ->persistent()
                ->send();
            return;
        }

        try {
            $tutupBukuService = app(TutupBukuService::class);

            // Validasi ada transaksi
            if (!$tutupBukuService->validatePeriode($this->tanggal_awal, $this->tanggal_akhir)) {
                Notification::make()
                    ->title('Tidak ada transaksi')
                    ->body('Tidak ada transaksi pada periode yang dipilih.')
                    ->warning()
                    ->send();
                return;
            }

            $this->preview = $tutupBukuService->getPreview($this->tanggal_awal, $this->tanggal_akhir);
            $this->showPreview = true;
            $this->showForm = false;

            Notification::make()
                ->title('Preview berhasil dibuat')
                ->success()
                ->send();

        } catch (\Exception $e) {
            Notification::make()
                ->title('Gagal membuat preview')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    public function prosesTutupBuku()
    {
        try {
            $tutupBukuService = app(TutupBukuService::class);

            $tutupBuku = $tutupBukuService->tutupBulanan(
                $this->periode,
                $this->tanggal_awal,
                $this->tanggal_akhir,
                Auth::id(),
                $this->catatan,
                $this->metode ?? 'perorangan'
            );

            Notification::make()
                ->title('Tutup Buku Berhasil!')
                ->body("Periode {$this->periode} telah berhasil ditutup.")
                ->success()
                ->persistent()
                ->send();

            // Reset form
            $this->resetForm();

            // Refresh table
            $this->dispatch('$refresh');

        } catch (\Exception $e) {
            Notification::make()
                ->title('Gagal melakukan tutup buku')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    public function batalPreview()
    {
        $this->showPreview = false;
        $this->showForm = true;
        $this->preview = [];
    }

    public function resetForm()
    {
        $lastMonth = now()->subMonth();
        $this->periode = $lastMonth->format('Y-m');
        $this->metode = 'perorangan';
        $this->tanggal_awal = $lastMonth->startOfMonth()->toDateString();
        $this->tanggal_akhir = $lastMonth->endOfMonth()->toDateString();
        $this->catatan = null;
        $this->showPreview = false;
        $this->showForm = true;
        $this->preview = [];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(TutupBuku::query()->latest())
            ->columns([
                Tables\Columns\TextColumn::make('periode')
                    ->label('Periode')
                    ->formatStateUsing(fn ($state) => Carbon::createFromFormat('Y-m', $state)->locale('id')->isoFormat('MMMM YYYY'))
                    ->sortable()
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('tanggal_awal')
                    ->label('Tanggal')
                    ->formatStateUsing(fn ($record) =>
                        Carbon::parse($record->tanggal_awal)->format('d/m/Y') . ' - ' .
                        Carbon::parse($record->tanggal_akhir)->format('d/m/Y')
                    ),

                Tables\Columns\TextColumn::make('total_penjualan')
                    ->label('Penjualan')
                    ->money('IDR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('laba_kotor')
                    ->label('Laba Kotor')
                    ->money('IDR')
                    ->sortable()
                    ->color(fn ($state) => $state >= 0 ? 'success' : 'danger'),

                Tables\Columns\TextColumn::make('laba_bersih')
                    ->label('Laba Bersih')
                    ->money('IDR')
                    ->sortable()
                    ->weight('bold')
                    ->color(fn ($state) => $state >= 0 ? 'success' : 'danger'),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'warning' => 'draft',
                        'success' => 'final',
                    ]),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Oleh')
                    ->default('-'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'final' => 'Final',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('Lihat')
                    ->icon('heroicon-o-eye')
                    ->modalHeading('Detail Tutup Buku')
                    ->modalContent(fn (TutupBuku $record) => view('filament.modals.tutup-buku-detail', ['record' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),

                Tables\Actions\Action::make('download_excel')
                    ->label('Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(fn (TutupBuku $record) => $this->downloadExcel($record)),

                Tables\Actions\Action::make('download_pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('danger')
                    ->url(fn (TutupBuku $record) =>
                        route('export.tutup-buku.pdf', $record->id)
                    )
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([
                // Kosongkan untuk keamanan
            ])
            ->emptyStateHeading('Belum ada tutup buku')
            ->emptyStateDescription('Lakukan tutup buku bulanan menggunakan form di atas')
            ->emptyStateIcon('heroicon-o-lock-closed');
    }

    public function downloadExcel(TutupBuku $record)
    {
        $profil = PengaturanToko::first();
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set column widths
        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(20);

        $row = 1;

        // === HEADER KOP ===
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("A{$row}", strtoupper($profil->nama_toko ?? 'NAMA TOKO'));
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("A{$row}", $profil->alamat ?? 'Alamat toko');
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("A{$row}", ($profil->email ?? 'email') . ' | Telp: ' . ($profil->no_telepon ?? '-'));
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $row++; // Empty

        // === JUDUL ===
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("A{$row}", 'LAPORAN TUTUP BUKU');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("A{$row}", 'Periode: ' . $record->nama_periode);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $row++; // Empty

        // === DATA ===
        $data = [
            ['Pendapatan', ''],
            ['   Penjualan', $record->total_penjualan],
            ['   Pendapatan Lain', $record->total_pendapatan_lain],
            ['Total Pendapatan', $record->total_penjualan + $record->total_pendapatan_lain],
            ['', ''],
            ['Harga Pokok Penjualan (HPP)', $record->total_hpp],
            ['', ''],
            ['Laba Kotor', $record->laba_kotor],
            ['', ''],
            ['Beban Operasional', ''],
            ['   Beban Operasional', $record->total_beban_operasional],
            ['   Beban Lainnya', $record->total_beban_lainnya],
            ['Total Beban', $record->total_beban_operasional + $record->total_beban_lainnya],
            ['', ''],
            ['LABA BERSIH', $record->laba_bersih],
        ];

        foreach ($data as $item) {
            $sheet->setCellValue("A{$row}", $item[0]);
            if ($item[1] !== '') {
                $sheet->setCellValue("B{$row}", $item[1]);
                $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }

            // Bold untuk total
            if (in_array($item[0], ['Total Pendapatan', 'Laba Kotor', 'Total Beban', 'LABA BERSIH'])) {
                $sheet->getStyle("A{$row}:B{$row}")->getFont()->setBold(true);

                if ($item[0] === 'LABA BERSIH') {
                    $sheet->getStyle("A{$row}:B{$row}")->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => '4472C4']
                        ],
                        'font' => ['color' => ['rgb' => 'FFFFFF']]
                    ]);
                }
            }

            $row++;
        }

        // Generate file
        $fileName = 'Tutup_Buku_' . $record->periode . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'tutup_buku_');
        $writer->save($tempFile);

        return response()->download($tempFile, $fileName)->deleteFileAfterSend(true);
    }
}
