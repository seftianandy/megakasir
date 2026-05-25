<?php

namespace App\Filament\Resources;

use App\Filament\Clusters\Pengaturan;
use App\Filament\Resources\PengaturanPrinterResource\Pages;
use App\Models\PengaturanPrinter;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PengaturanPrinterResource extends Resource
{
    protected static ?string $model = PengaturanPrinter::class;

    protected static ?string $navigationIcon = 'fluentui-print-48-o';

    protected static ?string $navigationLabel = 'Pengaturan Printer Global';

    protected static ?string $pluralModelLabel = 'Pengaturan Printer Global';

    protected static ?string $label = 'Pengaturan Printer Global';

    protected static ?string $slug = 'pengaturan-printer';

    protected static ?string $cluster = Pengaturan::class;

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Mode Cetak Global')
                    ->description('Pengaturan ini hanya menentukan mode cetak utama aplikasi. Untuk Print Agent per komputer kasir, gunakan halaman Print Agent.')
                    ->schema([
                        Forms\Components\TextInput::make('nama_printer')
                            ->label('Nama Pengaturan')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Select::make('tipe_koneksi')
                            ->label('Tipe Koneksi Printer')
                            ->options([
                                'local' => '🔌 Local (USB/Kabel)',
                                'bluetooth' => '📶 Bluetooth',
                                'thermal_agent' => '🖨️ Thermal Agent',
                            ])
                            ->default('local')
                            ->required()
                            ->live()
                            ->helperText(fn ($state) => match ($state) {
                                'bluetooth' => 'Printer terhubung melalui Bluetooth browser (Chrome).',
                                'thermal_agent' => 'Mode ini hanya menyalakan jalur print via browser. Konfigurasi terminal, URL Print Agent, dan printer default ada di halaman Print Agent.',
                                default => 'Printer terhubung langsung ke komputer melalui kabel USB atau jaringan lokal.',
                            }),
                    ]),

                Forms\Components\Section::make('Connector Lokal')
                    ->description('Diisi hanya untuk mode local. Field ini akan diabaikan saat mode Bluetooth atau Thermal Agent.')
                    ->schema([
                        Forms\Components\TextInput::make('windows_print_connector')
                            ->label('Windows Connector')
                            ->maxLength(255)
                            ->visible(fn (Get $get) => $get('tipe_koneksi') === 'local')
                            ->dehydrated(fn (Get $get) => $get('tipe_koneksi') === 'local'),

                        Forms\Components\TextInput::make('linux_print_connector')
                            ->label('Linux Connector')
                            ->maxLength(255)
                            ->visible(fn (Get $get) => $get('tipe_koneksi') === 'local')
                            ->dehydrated(fn (Get $get) => $get('tipe_koneksi') === 'local'),

                        Forms\Components\TextInput::make('macos_print_connector')
                            ->label('macOS Connector')
                            ->maxLength(255)
                            ->visible(fn (Get $get) => $get('tipe_koneksi') === 'local')
                            ->dehydrated(fn (Get $get) => $get('tipe_koneksi') === 'local'),
                    ]),

                Forms\Components\Placeholder::make('bluetooth_info')
                    ->label('Informasi Bluetooth')
                    ->content('Koneksi printer Bluetooth diatur langsung melalui browser Chrome.')
                    ->visible(fn (Get $get) => $get('tipe_koneksi') === 'bluetooth'),

                Forms\Components\Placeholder::make('thermal_agent_info')
                    ->label('Informasi Thermal Agent')
                    ->content('Gunakan halaman Print Agent untuk memilih terminal, URL, API key, dan printer default pada masing-masing komputer kasir.')
                    ->visible(fn (Get $get) => $get('tipe_koneksi') === 'thermal_agent'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama_printer')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tipe_koneksi')
                    ->label('Tipe Koneksi')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'bluetooth' => '📶 Bluetooth',
                        'thermal_agent' => '🖨️ Thermal Agent',
                        default => '🔌 Local',
                    })
                    ->color(fn ($state) => match ($state) {
                        'bluetooth' => 'info',
                        'thermal_agent' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('windows_print_connector')
                    ->searchable()
                    ->formatStateUsing(fn ($state, $record) => $record->isThermalAgent() ? '-' : ($state ?: '-'))
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('linux_print_connector')
                    ->searchable()
                    ->formatStateUsing(fn ($state, $record) => $record->isThermalAgent() ? '-' : ($state ?: '-'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('macos_print_connector')
                    ->searchable()
                    ->formatStateUsing(fn ($state, $record) => $record->isThermalAgent() ? '-' : ($state ?: '-'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),

                // Test Print Local (hanya tampil jika tipe local)
                Tables\Actions\Action::make('testPrint')
                    ->label('Test Print')
                    ->icon('heroicon-m-printer')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Test Print')
                    ->modalSubheading('Yakin ingin melakukan test print pada printer ini?')
                    ->modalButton('Ya, Cetak')
                    ->visible(fn ($record) => $record->tipe_koneksi === 'local')
                    ->action(function ($record) {
                        try {
                            // Langsung jalankan logic cetak
                            $os = PHP_OS_FAMILY;

                            if ($os === 'Windows') {
                                $connector = new \Mike42\Escpos\PrintConnectors\WindowsPrintConnector($record->windows_print_connector);
                                $printer = new \Mike42\Escpos\Printer($connector);
                                $printer->text("Tes cetak langsung dari printer\n\n\n\n\n");
                                $printer->cut();
                                $printer->close();
                            } elseif ($os === 'Linux') {
                                $connector = new \Mike42\Escpos\PrintConnectors\FilePrintConnector($record->linux_print_connector);
                                $printer = new \Mike42\Escpos\Printer($connector);
                                $printer->text("Tes cetak langsung dari printer\n\n\n\n\n");
                                $printer->cut();
                                $printer->close();
                            } elseif ($os === 'Darwin') {
                                $printerName = $record->macos_print_connector;
                                $timestamp = now()->format('Y-m-d H:i:s');
                                exec("printf 'Tes cetak langsung dari printer - $timestamp\n\n\n\n\n\n\n\n' | lp -d $printerName -o raw");
                            } else {
                                throw new \Exception("Sistem operasi tidak dikenali: $os");
                            }

                            \Filament\Notifications\Notification::make()
                                ->title('Cetak berhasil')
                                ->success()
                                ->send();

                        } catch (\Exception $e) {
                            \Filament\Notifications\Notification::make()
                                ->title('Gagal mencetak')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                // Test Print Bluetooth (hanya tampil jika tipe bluetooth)
                Tables\Actions\Action::make('testPrintBluetooth')
                    ->label('Test Print Bluetooth')
                    ->icon('heroicon-m-signal')
                    ->color('info')
                    ->visible(fn ($record) => $record->tipe_koneksi === 'bluetooth')
                    // ❌ HAPUS ->action() — jangan ada Livewire round-trip
                    // ❌ HAPUS ->extraAttributes dengan CustomEvent
                    // ✅ Panggil fungsi Bluetooth LANGSUNG dari onclick
                    ->extraAttributes([
                        'onclick' => <<<'JS'
                            event.stopImmediatePropagation();
                            event.preventDefault();
                            handleBluetoothTestPrint();
                            return false;
                        JS,
                    ]),

                // Test Print Agent (hanya tampil jika tipe print agent)
                Tables\Actions\Action::make('testPrintAgent')
                    ->label('Test Print Agent')
                    ->icon('heroicon-m-printer')
                    ->color('success')
                    ->visible(fn ($record) => $record->tipe_koneksi === 'thermal_agent')
                    ->action(function ($record) {
                        $printService = new \App\Services\PrintService;

                        if (! $printService->isOnline()) {
                            \Filament\Notifications\Notification::make()
                                ->title('Print Agent Offline')
                                ->body('Pastikan Print Agent sudah berjalan di komputer kasir ini.')
                                ->warning()
                                ->send();

                            return;
                        }

                        $result = $printService->testPrint();

                        \Filament\Notifications\Notification::make()
                            ->title($result['success'] ? 'Test Print Berhasil!' : 'Gagal')
                            ->body($result['message'])
                            ->{$result['success'] ? 'success' : 'danger'}()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['tipe_koneksi'] ?? null) !== 'local') {
            $data['windows_print_connector'] = null;
            $data['linux_print_connector'] = null;
            $data['macos_print_connector'] = null;
        }

        return $data;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPengaturanPrinters::route('/'),
            // 'create' => Pages\CreatePengaturanPrinter::route('/create'),
            // 'edit' => Pages\EditPengaturanPrinter::route('/{record}/edit'),
        ];
    }
}
