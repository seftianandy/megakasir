<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProdukResource\Pages;
use App\Filament\Resources\ProdukResource\RelationManagers;
use App\Filament\Clusters\DataProduk;
use App\Models\Produk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Support\RawJs;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Support\HtmlString;
use Pelmered\FilamentMoneyField\Forms\Components\MoneyInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class ProdukResource extends Resource
{
    protected static ?string $model = Produk::class;

    protected static ?string $navigationIcon = 'fluentui-box-24-o';

    protected static ?string $navigationLabel = 'Produk';

    protected static ?string $pluralModelLabel = 'Produk';

    protected static ?string $label = 'Produk';

    protected static ?string $cluster = DataProduk::class;

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Data Produk')
                            ->schema([
                                Forms\Components\TextInput::make('nama_produk')
                                    ->required()
                                    ->maxLength(255)
                                    ->reactive()
                                    ->debounce(500)
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        if (!empty($state)) {
                                            $set('kode_produk', ProdukResource::generateSkuFromName($state));
                                        }
                                    }),
                                Forms\Components\TextInput::make('kode_produk')
                                    ->label('Kode / SKU')
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('barcode')
                                    ->maxLength(255)
                                    ->suffixAction(
                                        Forms\Components\Actions\Action::make('generate_barcode')
                                            ->icon('heroicon-o-sparkles')
                                            ->action(function (Set $set) {
                                                $barcode = self::generateUniqueBarcode();
                                                $set('barcode', $barcode);

                                                Notification::make()
                                                    ->title('Barcode berhasil di-generate!')
                                                    ->success()
                                                    ->send();
                                            })
                                    ),
                                Forms\Components\Select::make('kategori_produk_id')
                                    ->relationship('kategoriProduk', 'nama_kategori')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                Forms\Components\Select::make('satuan_produk_id')
                                    ->relationship('satuanProduk', 'nama_satuan')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                Forms\Components\Select::make('supplier_id')
                                    ->relationship('supplier', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                Forms\Components\TextInput::make('stok_minimal')
                                    ->numeric()
                                    ->default(0)
                                    ->maxLength(10),
                                Forms\Components\TextInput::make('stok')
                                    ->label('Stok')
                                    ->numeric()
                                    ->readOnly()
                                    ->helperText(new HtmlString('Catatan:<br/><li>Stok tidak bisa diisi di halaman produk. <strong>Pengisian stok melalui mutasi stok</strong> dan stok pada produk akan otomatis terupdate.</li><li>Stok untuk produk dengan kategori <strong>Jasa</strong> akan selalu 0.</li>'))
                                    ->default(0),
                                Forms\Components\TextInput::make('keterangan')
                                    ->maxLength(255),
                        ])
                    ]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Data Produk')
                            ->schema([
                                Forms\Components\TextInput::make('harga_beli')
                                    ->prefix('Rp ')
                                    ->currencyMask(thousandSeparator: ',',decimalSeparator: '.',precision: 0)
                                    ->maxLength(15)
                                    ->helperText(new HtmlString('Catatan:<br/><li>Untuk harga beli produk dengan kategori <strong>Jasa</strong> masukkan 0.</li>'))
                                    ->required(),
                                Forms\Components\TextInput::make('harga_jual')
                                    ->prefix('Rp ')
                                    ->currencyMask(thousandSeparator: ',',decimalSeparator: '.',precision: 0)
                                    ->maxLength(15)
                                    ->required(),
                                Forms\Components\FileUpload::make('gambar')
                                    ->image()
                                    ->directory('produk')
                                    ->disk('public')
                                    ->visibility('public')
                                    ->preserveFilenames(),
                                Forms\Components\Toggle::make('is_active')
                                    ->default(true)
                                    ->required(),
                                Forms\Components\Toggle::make('is_discounted')
                                    ->disabled()
                                    ->reactive(),
                                Forms\Components\TextInput::make('diskon')
                                    ->prefix('Rp ')
                                    ->currencyMask(thousandSeparator: ',',decimalSeparator: '.',precision: 0)
                                    ->maxLength(15)
                                    ->required(fn (Get $get) => $get('is_discounted') === true)
                                    ->visible(fn (Get $get) => $get('is_discounted') === true)
                                    ->required(),
                        ])
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->columns([
                Tables\Columns\ImageColumn::make('gambar')
                    ->disk('public')
                    ->label('Gambar')
                    ->circular()
                    ->defaultImageUrl(asset('images/default-product.png')),
                Tables\Columns\TextColumn::make('kode_produk')
                    ->label('Kode / SKU')
                    ->searchable(),
                Tables\Columns\TextColumn::make('barcode')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_produk')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('harga_beli')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('harga_jual')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('satuanProduk.nama_satuan')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('stok')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('stok_minimal')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status_stok')
                    ->label('Status Stok')
                    ->badge()
                    ->colors([
                        'danger' => fn (Produk $record) => $record->stok === 0,
                        'warning' => fn (Produk $record) => $record->stok > 0 && $record->stok <= $record->stok_minimal,
                        'success' => fn (Produk $record) => $record->stok > $record->stok_minimal,
                    ])
                    ->getStateUsing(fn (Produk $record) =>
                        $record->stok === 0 ? 'Stok Habis' :
                        ($record->stok <= $record->stok_minimal ? 'Warning: Stok Minimal' : 'Aman')
                    ),
                Tables\Columns\TextColumn::make('kategoriProduk.nama_kategori')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('keterangan')
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_discounted')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('status_stok')
                    ->label('Status Stok')
                    ->options([
                        'habis' => 'Stok Habis',
                        'minimal' => 'Stok Minimal',
                        'aman' => 'Stok Aman',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value']) {
                            'habis' => $query->where('stok', 0),
                            'minimal' => $query->whereColumn('stok', '<=', 'stok_minimal')->where('stok', '>', 0),
                            'aman' => $query->whereColumn('stok', '>', 'stok_minimal'),
                            default => $query,
                        };
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('generate_sku')
                        ->label('Generate SKU')
                        ->icon('heroicon-o-tag')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Generate SKU')
                        ->modalDescription('Apakah Anda yakin ingin generate SKU untuk produk yang dipilih? Hanya produk yang belum memiliki SKU yang akan di-generate.')
                        ->modalSubmitActionLabel('Ya, Generate')
                        ->action(function (Collection $records) {
                            // Filter produk yang sudah punya SKU
                            $hasSku = $records->filter(fn($record) => !empty($record->kode_produk));

                            // Jika semua produk sudah punya SKU atau hanya 1 produk yang sudah punya SKU
                            if ($hasSku->count() === $records->count() || ($records->count() === 1 && $hasSku->count() === 1)) {
                                Notification::make()
                                    ->title('Gagal Generate SKU!')
                                    ->body('Semua produk yang dipilih sudah memiliki kode SKU. Proses dibatalkan.')
                                    ->danger()
                                    ->send();
                                return;
                            }

                            // Generate SKU untuk produk yang belum punya
                            $count = 0;
                            foreach ($records as $record) {
                                if (empty($record->kode_produk) && !empty($record->nama_produk)) {
                                    $record->update([
                                        'kode_produk' => self::generateSkuFromName($record->nama_produk),
                                    ]);
                                    $count++;
                                }
                            }

                            Notification::make()
                                ->title('Berhasil Generate SKU!')
                                ->body("$count produk berhasil di-generate kode SKU-nya.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('generate_barcode')
                        ->label('Generate Barcode')
                        ->icon('heroicon-o-qr-code')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Generate Barcode')
                        ->modalDescription('Apakah Anda yakin ingin generate barcode untuk produk yang dipilih? Hanya produk yang belum memiliki barcode yang akan di-generate.')
                        ->modalSubmitActionLabel('Ya, Generate')
                        ->action(function (Collection $records) {
                            // Cek produk yang sudah memiliki barcode
                            $hasBarcode = $records->filter(fn($record) => !empty($record->barcode));

                            if ($hasBarcode->count() > 0) {
                                Notification::make()
                                    ->title('Gagal Generate Barcode!')
                                    ->body('Terdapat ' . $hasBarcode->count() . ' produk yang sudah memiliki barcode. Proses dibatalkan.')
                                    ->danger()
                                    ->send();
                                return;
                            }

                            // Generate barcode untuk produk yang belum memiliki
                            $count = 0;
                            foreach ($records as $record) {
                                $record->update([
                                    'barcode' => self::generateUniqueBarcode()
                                ]);
                                $count++;
                            }

                            Notification::make()
                                ->title('Berhasil generate barcode!')
                                ->body("$count produk berhasil di-generate barcodenya.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('print_barcode')
                        ->label('Cetak Barcode')
                        ->icon('heroicon-o-printer')
                        ->color('primary')
                        ->requiresConfirmation()
                        ->modalHeading('Cetak Barcode')
                        ->modalDescription('Apakah Anda yakin ingin mencetak barcode untuk produk yang dipilih?')
                        ->modalSubmitActionLabel('Ya, Cetak')
                        ->action(function (Collection $records) {
                            // Cek produk yang tidak memiliki barcode
                            $withoutBarcode = $records->filter(fn($record) => empty($record->barcode));

                            if ($withoutBarcode->count() > 0) {
                                $productNames = $withoutBarcode->pluck('nama_produk')->take(5)->implode(', ');
                                $remaining = $withoutBarcode->count() > 5 ? ' dan ' . ($withoutBarcode->count() - 5) . ' produk lainnya' : '';

                                Notification::make()
                                    ->title('Tidak Bisa Mencetak Barcode!')
                                    ->body('Terdapat ' . $withoutBarcode->count() . ' produk yang tidak memiliki barcode: ' . $productNames . $remaining . '. Silakan masukkan barcode produk atau gunakan fitur Generate Barcode terlebih dahulu.')
                                    ->danger()
                                    ->persistent()
                                    ->send();
                                return;
                            }

                            return self::printBarcodes($records);
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Generate unique 13-digit barcode
     */
    public static function generateUniqueBarcode(): string
    {
        do {
            // Generate 13 digit random number
            $barcode = '';
            for ($i = 0; $i < 13; $i++) {
                $barcode .= random_int(0, 9);
            }

            // Check if barcode already exists
            $exists = Produk::where('barcode', $barcode)->exists();
        } while ($exists);

        return $barcode;
    }

    /**
     * Print barcodes to PDF
     */
    public static function printBarcodes(Collection $products)
    {
        // Filter hanya produk yang memiliki barcode
        $productsWithBarcode = $products->filter(function($product) {
            return !empty($product->barcode);
        });

        // Jika tidak ada produk dengan barcode
        if ($productsWithBarcode->count() === 0) {
            Notification::make()
                ->title('Tidak Ada Barcode')
                ->body('Tidak ada produk dengan barcode yang bisa dicetak.')
                ->warning()
                ->send();
            return null;
        }

        $pdf = Pdf::loadView('pdf.barcode', [
            'products' => $productsWithBarcode
        ]);

        $pdf->setPaper('a4', 'portrait');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'barcode-' . now()->format('YmdHis') . '.pdf');
    }

    /**
     * Generate SKU berdasarkan nama produk
     */
    public static function generateSkuFromName(string $namaProduk): string
    {
        // Ambil kata pertama dari nama produk
        $words = explode(' ', trim($namaProduk));
        $firstWord = ucfirst($words[0]); // "Detergen"

        // Tambahkan prefix + kata pertama + random unik
        do {
            $sku = 'PRD-' . $firstWord . '-' . strtoupper(Str::random(5));

            $exists = Produk::where('kode_produk', $sku)->exists();
        } while ($exists);

        return $sku;
    }

    public static function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['kode_produk']) && !empty($data['nama_produk'])) {
            $data['kode_produk'] = self::generateSkuFromName($data['nama_produk']);
        }

        return $data;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'kategoriProduk',
                'satuanProduk',
            ])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('admin');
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
            'index' => Pages\ListProduks::route('/'),
            'create' => Pages\CreateProduk::route('/create'),
            'edit' => Pages\EditProduk::route('/{record}/edit'),
        ];
    }
}
