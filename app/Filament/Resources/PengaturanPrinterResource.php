<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PengaturanPrinterResource\Pages;
use App\Filament\Resources\PengaturanPrinterResource\RelationManagers;
use App\Filament\Clusters\Pengaturan;
use App\Models\PengaturanPrinter;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PengaturanPrinterResource extends Resource
{
    protected static ?string $model = PengaturanPrinter::class;

    protected static ?string $navigationIcon = 'fluentui-print-48-o';

    protected static ?string $navigationLabel = 'Pengaturan Printer';

    protected static ?string $pluralModelLabel = 'Pengaturan Printer';

    protected static ?string $label = 'Pengaturan Printer';

    protected static ?string $slug = 'pengaturan-printer';

    protected static ?string $cluster = Pengaturan::class;

    protected static ?int $navigationSort = 2;


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nama_printer')
                    ->required()
                    ->maxLength(255),

                Forms\Components\Select::make('tipe_koneksi')
                    ->label('Tipe Koneksi Printer')
                    ->options([
                        'local' => '🔌 Local (USB/Kabel)',
                        'bluetooth' => '📶 Bluetooth',
                    ])
                    ->default('local')
                    ->required()
                    ->live()
                    ->helperText(fn ($state) => $state === 'bluetooth'
                        ? 'Printer akan terhubung melalui Bluetooth browser (Chrome). Pastikan printer Bluetooth sudah menyala dan dalam jangkauan.'
                        : 'Printer terhubung langsung ke komputer melalui kabel USB atau jaringan lokal.'
                    ),

                // OS Connector fields - hidden when bluetooth is selected
                Forms\Components\TextInput::make('windows_print_connector')
                    ->maxLength(255)
                    ->visible(fn (Forms\Get $get) => $get('tipe_koneksi') !== 'bluetooth'),
                Forms\Components\TextInput::make('linux_print_connector')
                    ->maxLength(255)
                    ->visible(fn (Forms\Get $get) => $get('tipe_koneksi') !== 'bluetooth'),
                Forms\Components\TextInput::make('macos_print_connector')
                    ->maxLength(255)
                    ->visible(fn (Forms\Get $get) => $get('tipe_koneksi') !== 'bluetooth'),

                // Info placeholder when bluetooth is selected
                Forms\Components\Placeholder::make('bluetooth_info')
                    ->label('Informasi Bluetooth')
                    ->content('Koneksi printer Bluetooth diatur langsung melalui browser Chrome saat mencetak struk. Tidak perlu mengisi konfigurasi connector. Pastikan printer Bluetooth sudah menyala dan dalam mode pairing.')
                    ->visible(fn (Forms\Get $get) => $get('tipe_koneksi') === 'bluetooth'),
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
                    ->formatStateUsing(fn ($state) => $state === 'bluetooth' ? '📶 Bluetooth' : '🔌 Local')
                    ->color(fn ($state) => $state === 'bluetooth' ? 'info' : 'gray'),
                Tables\Columns\TextColumn::make('windows_print_connector')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('linux_print_connector')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('macos_print_connector')
                    ->searchable()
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPengaturanPrinters::route('/'),
            // 'create' => Pages\CreatePengaturanPrinter::route('/create'),
            // 'edit' => Pages\EditPengaturanPrinter::route('/{record}/edit'),
        ];
    }
}
