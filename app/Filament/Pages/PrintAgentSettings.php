<?php

namespace App\Filament\Pages;

use App\Filament\Clusters\Pengaturan;
use App\Filament\Resources\PrintTerminalResource;
use App\Models\PengaturanToko;
use App\Models\PrintTerminal;
use Filament\Pages\Page;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Livewire\Attributes\On;

class PrintAgentSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-printer';
    protected static ?string $navigationLabel = 'Print Agent';

    protected static ?string $pluralModelLabel = 'Print Agent';

    protected static ?string $label = 'Print Agent';

    protected static ?string $slug = 'print-agent';

    protected static ?string $cluster = Pengaturan::class;

    protected static ?int $navigationSort = 3;
    protected static string $view = 'filament.pages.print-agent-settings';

    public ?array $data = [];
    public bool $agentStatus = false;
    public ?string $storeLogoPngBase64 = null;

    public function mount(): void
    {
        // Nilai default saja — akan di-override oleh JS dari localStorage setelah page load
        $this->form->fill([
            'terminal_id' => '',
            'agent_url' => 'http://localhost:6789',
            'agent_key' => '',
            'printer_name' => null,
        ]);

        $this->storeLogoPngBase64 = $this->buildLogoPngBase64(PengaturanToko::first());
    }

    // Terima config dari localStorage browser via JS setelah page load
    #[On('print-restore-config')]
    public function onRestoreConfig(string $terminal_id = '', string $agent_url = '', string $agent_key = '', string $printer_name = ''): void
    {
        $this->form->fill([
            'terminal_id' => $terminal_id,
            'agent_url' => $agent_url ?: 'http://localhost:6789',
            'agent_key' => $agent_key,
            'printer_name' => $printer_name ?: null,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Konfigurasi Print Agent')
                    ->description('Pilih terminal dari master data Terminal Print. Satu browser = satu terminal aktif.')
                    ->schema([
                        Select::make('terminal_id')
                            ->label('Nama Terminal')
                            ->options(fn () => PrintTerminal::query()
                                ->orderBy('nama_terminal')
                                ->get()
                                ->mapWithKeys(fn (PrintTerminal $terminal) => [
                                    $terminal->terminal_id => $terminal->nama_terminal . ($terminal->agent_url ? ' - ' . $terminal->agent_url : ''),
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if (blank($state)) {
                                    $set('agent_url', 'http://localhost:6789');
                                    $set('agent_key', '');

                                    return;
                                }

                                $terminal = PrintTerminal::where('terminal_id', $state)->first();

                                if (! $terminal) {
                                    $set('agent_url', 'http://localhost:6789');
                                    $set('agent_key', '');
                                    $set('printer_name', null);

                                    return;
                                }

                                $set('agent_url', $terminal->agent_url ?: 'http://localhost:6789');
                                $set('agent_key', $terminal->agent_key ?? '');
                                $set('printer_name', $terminal->printer_name);
                            })
                            ->helperText('Terminal yang dipilih akan dipakai browser ini untuk cetak transaksi otomatis. Kelola daftar terminal di halaman Terminal Print.'),

                        TextInput::make('agent_url')
                            ->label('URL Print Agent')
                            ->placeholder('http://localhost:6789')
                            ->live(debounce: 500)
                            ->helperText('Gunakan localhost hanya jika browser dan Print Agent berjalan di mesin yang sama. Jika aplikasi dibuka dari mesin lain atau VM VirtualBox bridged, isi IP/hostname mesin yang menjalankan Print Agent, misalnya http://192.168.1.10:6789.')
                            ->required(),

                        TextInput::make('agent_key')
                            ->label('API Key')
                            ->password()
                            ->revealable()
                            ->live(debounce: 500)
                            ->helperText('Sama dengan PRINT_AGENT_KEY di file .env Print Agent.')
                            ->required(),

                        TextInput::make('printer_name')
                            ->label('Printer Default')
                            ->maxLength(255)
                            ->placeholder('Kosongkan untuk memakai default printer dari Print Agent')
                            ->helperText('Isi nama printer jika ingin memaksa printer tertentu. Jika kosong, sistem akan memakai printer default yang sudah diatur di Print Agent komputer itu.')
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? trim((string) $state) : null)
                            ->live(),
                    ])
                    ->footerActions([
                        Action::make('save_config')
                            ->label('Simpan Konfigurasi')
                            ->action('saveConfig')
                            ->color('primary'),

                        Action::make('test_connection')
                            ->label('Test Koneksi')
                            ->action('testConnection')
                            ->color('gray'),

                        Action::make('test_print')
                            ->label('🖨️ Test Print')
                            ->action('testPrint')
                            ->color('success'),

                        Action::make('manage_terminals')
                            ->label('Kelola Terminal')
                            ->url(fn () => PrintTerminalResource::getUrl('index'))
                            ->color('gray'),
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * Simpan config ke DB via Livewire (tidak pakai out-of-band fetch dari JS),
     * lalu dispatch event ke JS hanya untuk update localStorage.
     *
     * Ini mencegah raw fetch POST dari JS yang dapat merusak session
     * integrity Filament (AuthenticateSession middleware).
     */
    public function saveConfig(): void
    {
        $data = $this->form->getState();
        $printerName = filled($data['printer_name'] ?? null) ? trim((string) $data['printer_name']) : null;

        // Simpan ke DB langsung dari Livewire — tidak lewat HTTP request terpisah
        $terminal = PrintTerminal::where('terminal_id', $data['terminal_id'])->first();
        if ($terminal) {
            $terminal->fill([
                'agent_url'    => $data['agent_url'],
                'agent_key'    => $data['agent_key'],
                'printer_name' => $printerName,
                'is_active'    => true,
                'last_seen_at' => now(),
            ])->save();
        }

        // Dispatch ke JS hanya untuk update localStorage (tanpa server POST dari JS)
        $this->dispatch('print-persist-local', [
            'terminal_id'  => $data['terminal_id'],
            'agent_url'    => $data['agent_url'],
            'api_key'      => $data['agent_key'],
            'printer_name' => $printerName,
        ]);

        Notification::make()
            ->title('Konfigurasi Tersimpan')
            ->body('Pengaturan Print Agent disimpan di browser ini.')
            ->success()
            ->send();
    }

    /**
     * Test koneksi — dilakukan oleh JS, hasilnya dikirim balik via event
     */
    public function testConnection(): void
    {
        $data = $this->form->getState();
        $printerName = filled($data['printer_name'] ?? null) ? trim((string) $data['printer_name']) : null;

        $this->dispatch('print-test-connection', [
            'terminal_id' => $data['terminal_id'],
            'agent_url' => $data['agent_url'],
            'api_key'   => $data['agent_key'],
            'printer_name' => $printerName,
        ]);
    }

    public function testPrint(): void
    {
        $data = $this->form->getState();
        $printerName = filled($data['printer_name'] ?? null) ? trim((string) $data['printer_name']) : null;
        $this->storeLogoPngBase64 = $this->buildLogoPngBase64(PengaturanToko::first());

        // Sync localStorage terlebih dahulu (tanpa server POST), lalu lakukan test print
        $this->dispatch('print-persist-local', [
            'terminal_id' => $data['terminal_id'],
            'agent_url'   => $data['agent_url'],
            'api_key'     => $data['agent_key'],
            'printer_name' => $printerName,
        ]);

        $this->dispatch('print-test', [
            'printer_name'    => $printerName,
            'logo_png_base64' => $this->storeLogoPngBase64,
        ]);
    }

    protected function buildLogoPngBase64(?PengaturanToko $toko): ?string
    {
        if (! $toko || blank($toko->logo)) {
            return null;
        }

        try {
            $logoPath = $toko->resolvePrintReadyLogoPath();

            if (! $logoPath) {
                return null;
            }

            return base64_encode(file_get_contents($logoPath));
        } catch (\Throwable) {
            return null;
        }
    }

    // ─── Event Listeners ──────────────────────────────────────────────────────

    #[On('print-success')]
    public function onPrintSuccess(string $message = ''): void
    {
        Notification::make()
            ->title('Berhasil')
            ->body($message ?: 'Operasi print berhasil.')
            ->success()
            ->send();

        $this->agentStatus = true;
    }

    #[On('print-failed')]
    public function onPrintFailed(string $message = ''): void
    {
        Notification::make()
            ->title('Gagal')
            ->body($message ?: 'Print Agent tidak merespons.')
            ->danger()
            ->send();
    }

    #[On('print-cors-warning')]
    public function onPrintCorsWarning(string $agent_url = ''): void
    {
        $url = $agent_url ?: 'http://localhost:6789';

        Notification::make()
            ->title('Koneksi Diblokir oleh Browser (CORS / Private Network Access)')
            ->body(
                "Aplikasi Anda terdeteksi berjalan pada HTTP (bukan HTTPS). "
                . "Browser modern memblokir request dari halaman HTTP ke {$url} demi keamanan (Private Network Access). "
                . "Buka menu \u{1f527} Troubleshooting di bawah untuk melihat langkah-langkah solusinya, "
                . "atau gunakan HTTPS pada domain VPS Anda."
            )
            ->warning()
            ->persistent()
            ->send();

        // Tetap tandai sebagai offline
        $this->agentStatus = false;
    }

    #[On('print-agent-status')]
    public function onAgentStatus(bool $online): void
    {
        $this->agentStatus = $online;
    }
}
