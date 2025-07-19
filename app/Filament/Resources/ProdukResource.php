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
use Illuminate\Support\HtmlString;
use Pelmered\FilamentMoneyField\Forms\Components\MoneyInput;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Collection;
use Filament\Notifications\Notification;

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
                                Forms\Components\TextInput::make('kode_produk')
                                    ->label('Kode produk (SKU)')
                                    ->placeholder('Opsional')
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('barcode')
                                    ->maxLength(255)
                                    ->placeholder('Generate barcode jika tidak ada')
                                    ->suffixAction(
                                        Forms\Components\Actions\Action::make('generateBarcode')
                                            ->icon('heroicon-m-sparkles')
                                            ->color('warning')
                                            ->tooltip('Generate Barcode Otomatis')
                                            ->action(function (Forms\Set $set) {
                                                $barcode = '999' . str_pad(random_int(1, 9999999999), 10, '0', STR_PAD_LEFT);
                                                $set('barcode', $barcode);
                                            })
                                    ),
                                Forms\Components\TextInput::make('nama_produk')
                                    ->required()
                                    ->maxLength(255),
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
                                    ->image() // hanya izinkan gambar
                                    ->directory('produk') // disimpan di storage/app/public/produk
                                    ->disk('public') // menggunakan disk 'public'
                                    ->visibility('public') // agar bisa diakses publik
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
            ->columns([
                Tables\Columns\TextColumn::make('nama_produk')
                    ->searchable(),
                Tables\Columns\ImageColumn::make('gambar')
                    ->label('Gambar')
                    ->circular()
                    ->extraImgAttributes(['loading' => 'lazy'])
                    ->getStateUsing(function ($record) {
                        $gambar = $record->gambar;

                        // Kalau tidak ada gambar, kembalikan URL default di public/images
                        if (!$gambar || !Storage::disk('public')->exists($gambar)) {
                            return asset('images/default-product.png');
                        }

                        // File ada di storage/app/public
                        return asset('storage/' . ltrim($gambar, '/'));
                    }),
                Tables\Columns\TextColumn::make('stok')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('harga_beli')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('harga_jual')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('barcode')
                    ->searchable(),
                Tables\Columns\TextColumn::make('kode_produk')
                    ->label('Kode (SKU)')
                    ->searchable(),
                Tables\Columns\TextColumn::make('kategoriProduk.nama_kategori')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('satuanProduk.nama_satuan')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('stok_minimal')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status_stok')
                    ->label('Status Stok')
                    ->badge()
                    ->colors([
                        'success' => fn (Produk $record) =>
                            strtolower(optional($record->kategoriProduk)->nama_kategori) === 'jasa' ||
                            $record->stok > $record->stok_minimal,

                        'warning' => fn (Produk $record) =>
                            $record->stok > 0 && $record->stok <= $record->stok_minimal &&
                            strtolower(optional($record->kategoriProduk)->nama_kategori) !== 'jasa',

                        'danger' => fn (Produk $record) =>
                            $record->stok === 0 &&
                            strtolower(optional($record->kategoriProduk)->nama_kategori) !== 'jasa',
                    ])
                    ->getStateUsing(fn (Produk $record) =>
                        strtolower(optional($record->kategoriProduk)->nama_kategori) === 'jasa'
                            ? 'Aman'
                            : ($record->stok === 0
                                ? 'Stok Habis'
                                : ($record->stok <= $record->stok_minimal
                                    ? 'Warning: Stok Minimal'
                                    : 'Aman'))
                    ),
                Tables\Columns\TextColumn::make('keterangan')
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
                // Tables\Columns\IconColumn::make('is_discounted')
                //     ->boolean(),
                // Tables\Columns\TextColumn::make('diskon')
                //     ->numeric()
                //     ->sortable(),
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
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),

                    // ✅ Bulk Download Barcode
                    Tables\Actions\BulkAction::make('download_barcode')
                        ->label('Download Barcode')
                        ->icon('heroicon-o-printer')
                        ->action(function (Collection $records) {
                            $produkTerpilih = $records->filter(fn ($produk) => !is_null($produk->barcode));

                            if ($produkTerpilih->isEmpty()) {
                                Notification::make()
                                    ->title('Produk tidak mempunyai barcode.')
                                    ->danger()
                                    ->body('Silahkan generate barcode pada form edit atau masukkan barcode produk dengan barcode scanner.')
                                    ->send();
                                return;
                            }

                            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('exports.barcode-pdf', [
                                'produks' => $produkTerpilih,
                            ])->setPaper('a4');

                            return response()->streamDownload(
                                fn () => print($pdf->output()),
                                'barcode-terpilih.pdf'
                            );
                        }),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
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
