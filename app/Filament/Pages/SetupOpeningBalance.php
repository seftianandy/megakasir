<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use App\Models\OpeningBalance;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Artisan;
use App\Filament\Clusters\Pengaturan;

class SetupOpeningBalance extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';
    protected static string $view = 'filament.pages.setup-opening-balance';

    protected static ?string $cluster = Pengaturan::class;
    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Setup Saldo Awal';
    protected static ?string $title = 'Setup Saldo Awal (Opening Balance)';

    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];
    public $tanggal_cutoff;
    public $modal_awal;
    public $kas_awal;
    public $piutang_awal;
    public $persediaan_awal;
    public $utang_awal;
    public $laba_ditahan_awal;
    public $keterangan;

    public function mount(): void
    {
        $latest = OpeningBalance::latest('tanggal_cutoff')->first();

        if ($latest) {
            $this->form->fill([
                'tanggal_cutoff' => $latest->tanggal_cutoff,
                'modal_awal' => $latest->modal_awal,
                'kas_awal' => $latest->kas_awal,
                'piutang_awal' => $latest->piutang_awal,
                'persediaan_awal' => $latest->persediaan_awal,
                'utang_awal' => $latest->utang_awal,
                'laba_ditahan_awal' => $latest->laba_ditahan_awal,
                'keterangan' => $latest->keterangan,
            ]);
        } else {
            $this->form->fill([
                'tanggal_cutoff' => now()->startOfYear()->toDateString(),
                'kas_awal' => 0,
                'piutang_awal' => 0,
                'persediaan_awal' => 0,
                'utang_awal' => 0,
                'laba_ditahan_awal' => 0,
            ]);
        }
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Cut-off Date')
                    ->description('Tentukan tanggal mulai sistem akuntansi baru diterapkan. Biasanya tanggal 1 Januari tahun berjalan.')
                    ->schema([
                        Forms\Components\DatePicker::make('tanggal_cutoff')
                            ->label('Tanggal Cut-off')
                            ->required()
                            ->native(false)
                            ->helperText('Contoh: 1 Januari 2025 (untuk memulai pencatatan dari tahun 2025)')
                            ->maxDate(now()),
                    ]),

                Forms\Components\Section::make('Saldo Awal AKTIVA (Aset)')
                    ->description('Isi saldo awal untuk setiap komponen aktiva')
                    ->schema([
                        Forms\Components\TextInput::make('kas_awal')
                            ->label('Kas Awal')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->reactive()
                            ->helperText('Uang tunai + saldo bank pada tanggal cut-off'),

                        Forms\Components\TextInput::make('piutang_awal')
                            ->label('Piutang Awal')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->reactive()
                            ->helperText('Tagihan ke pelanggan yang belum dibayar'),

                        Forms\Components\TextInput::make('persediaan_awal')
                            ->label('Persediaan Awal')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->reactive()
                            ->helperText('Nilai barang yang ada di gudang (stok × harga beli)'),

                        Forms\Components\Placeholder::make('total_aktiva')
                            ->label('Total Aktiva Awal')
                            ->content(function ($get) {
                                $total = ($get('kas_awal') ?? 0) + ($get('piutang_awal') ?? 0) + ($get('persediaan_awal') ?? 0);
                                return 'Rp ' . number_format($total, 0, ',', '.');
                            }),
                    ])->columns(2),

                Forms\Components\Section::make('Saldo Awal PASSIVA (Kewajiban & Modal)')
                    ->description('Isi saldo awal untuk setiap komponen passiva')
                    ->schema([
                        Forms\Components\TextInput::make('utang_awal')
                            ->label('Utang Awal')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->reactive()
                            ->helperText('Hutang ke supplier/kreditor yang belum dibayar'),

                        Forms\Components\TextInput::make('laba_ditahan_awal')
                            ->label('Laba Ditahan Awal')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->reactive()
                            ->helperText('Akumulasi laba/rugi dari periode sebelumnya'),

                        Forms\Components\Placeholder::make('modal_awal_calculated')
                            ->label('Modal Awal (Auto Calculate)')
                            ->content(function ($get) {
                                $totalAktiva = ($get('kas_awal') ?? 0) + ($get('piutang_awal') ?? 0) + ($get('persediaan_awal') ?? 0);
                                $utang = $get('utang_awal') ?? 0;
                                $labaDitahan = $get('laba_ditahan_awal') ?? 0;
                                $modal = $totalAktiva - $utang - $labaDitahan;
                                return 'Rp ' . number_format($modal, 0, ',', '.');
                            })
                            ->helperText('Dihitung otomatis: Total Aktiva - Utang - Laba Ditahan'),

                        Forms\Components\Placeholder::make('total_passiva')
                            ->label('Total Passiva Awal')
                            ->content(function ($get) {
                                $totalAktiva = ($get('kas_awal') ?? 0) + ($get('piutang_awal') ?? 0) + ($get('persediaan_awal') ?? 0);
                                return 'Rp ' . number_format($totalAktiva, 0, ',', '.');
                            }),

                        Forms\Components\Placeholder::make('status_balance')
                            ->label('Status Neraca')
                            ->content(function ($get) {
                                $totalAktiva = ($get('kas_awal') ?? 0) + ($get('piutang_awal') ?? 0) + ($get('persediaan_awal') ?? 0);
                                $utang = $get('utang_awal') ?? 0;
                                $labaDitahan = $get('laba_ditahan_awal') ?? 0;
                                $modal = $totalAktiva - $utang - $labaDitahan;
                                $totalPassiva = $utang + $modal + $labaDitahan;

                                $isBalance = abs($totalAktiva - $totalPassiva) < 0.01;

                                if ($isBalance) {
                                    return '✅ BALANCE (Aktiva = Passiva)';
                                } else {
                                    $selisih = $totalAktiva - $totalPassiva;
                                    return '❌ TIDAK BALANCE (Selisih: Rp ' . number_format(abs($selisih), 0, ',', '.') . ')';
                                }
                            }),
                    ])->columns(2),

                Forms\Components\Section::make('Keterangan')
                    ->schema([
                        Forms\Components\Textarea::make('keterangan')
                            ->label('Keterangan/Catatan')
                            ->rows(3)
                            ->placeholder('Contoh: Opening balance per 1 Januari 2025 berdasarkan data historis sistem lama'),
                    ]),
                Forms\Components\Actions::make([
                    Forms\Components\Actions\Action::make('hitung_otomatis')
                        ->label('🧮 Hitung Otomatis dari Data Historis')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Hitung Otomatis Opening Balance')
                        ->modalDescription('Sistem akan menghitung saldo awal secara otomatis berdasarkan data transaksi historis sampai tanggal cut-off yang Anda tentukan.')
                        ->modalSubmitActionLabel('Ya, Hitung Otomatis')
                        ->action(function () {
                            $tanggal = $this->data['tanggal_cutoff'] ?? now()->startOfYear()->toDateString();

                            try {
                                Artisan::call('neraca:opening-balance', [
                                    'tanggal' => $tanggal,
                                    '--force' => true
                                ]);

                                // Reload data
                                $this->mount();

                                Notification::make()
                                    ->title('Berhasil!')
                                    ->body('Opening balance berhasil dihitung otomatis')
                                    ->success()
                                    ->send();
                            } catch (\Exception $e) {
                                Notification::make()
                                    ->title('Gagal!')
                                    ->body('Error: ' . $e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),

                    Forms\Components\Actions\Action::make('simpan')
                        ->label('💾 Simpan')
                        ->color('primary')
                        ->action('submit'),
                ])
            ])
            ->statePath('data');
    }

    public function submit()
    {
        $data = $this->form->getState();

        // Hitung modal awal
        $totalAktiva = ($data['kas_awal'] ?? 0) + ($data['piutang_awal'] ?? 0) + ($data['persediaan_awal'] ?? 0);
        $utang = $data['utang_awal'] ?? 0;
        $labaDitahan = $data['laba_ditahan_awal'] ?? 0;
        $data['modal_awal'] = $totalAktiva - $utang - $labaDitahan;

        try {
            OpeningBalance::updateOrCreate(
                ['tanggal_cutoff' => $data['tanggal_cutoff']],
                $data
            );

            Notification::make()
                ->title('Berhasil!')
                ->body('Opening balance berhasil disimpan')
                ->success()
                ->send();

            // Reload data
            $this->mount();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Gagal!')
                ->body('Error: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }
}
