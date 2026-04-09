<?php

namespace App\Filament\Pages;

use App\Filament\Clusters\Pengaturan;
use App\Services\PrintServiceHybrid;
use Filament\Pages\Page;
use Filament\Forms\Components\Section;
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

    public function mount(): void
    {
        $this->form->fill([
            'agent_url' => 'http://localhost:6789',
            'agent_key' => config('print.agent_key'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Konfigurasi Print Agent')
                    ->description('Pengaturan ini tersimpan di browser komputer kasir ini saja.')
                    ->schema([
                        TextInput::make('agent_url')
                            ->label('URL Print Agent')
                            ->placeholder('http://localhost:6789')
                            ->helperText('Biasanya http://localhost:6789 jika Print Agent jalan di komputer ini.')
                            ->required(),

                        TextInput::make('agent_key')
                            ->label('API Key')
                            ->password()
                            ->revealable()
                            ->helperText('Sama dengan PRINT_AGENT_KEY di file .env Print Agent.')
                            ->required(),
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
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * Simpan config ke localStorage browser kasir via JS event
     */
    public function saveConfig(): void
    {
        $data = $this->form->getState();

        // Dispatch ke JS untuk simpan ke localStorage
        (new PrintServiceHybrid)->dispatchSaveConfig(
            $this,
            $data['agent_url'],
            $data['agent_key']
        );
    }

    /**
     * Test koneksi — dilakukan oleh JS, hasilnya dikirim balik via event
     */
    public function testConnection(): void
    {
        $data = $this->form->getState();

        $this->dispatch('print-test-connection', [
            'agent_url' => $data['agent_url'],
            'api_key'   => $data['agent_key'],
        ]);
    }

    public function testPrint(): void
    {
        $data = $this->form->getState();

        $this->dispatch('print-save-config', [
            'agent_url' => $data['agent_url'],
            'api_key'   => $data['agent_key'],
        ]);

        (new PrintServiceHybrid)->dispatchTestPrint($this);
    }

    // Terima event sukses dari JS
    #[On('print-config-saved')]
    public function onConfigSaved(): void
    {
        Notification::make()
            ->title('Konfigurasi Tersimpan')
            ->body('Pengaturan Print Agent disimpan di browser ini.')
            ->success()
            ->send();
    }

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

        $this->agentStatus = false;
    }

    #[On('print-agent-status')]
    public function onAgentStatus(bool $online): void
    {
        $this->agentStatus = $online;
    }
}
