<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StokMasukResource\Pages;
use App\Filament\Resources\StokMasukResource\RelationManagers;
use App\Filament\Clusters\Stok;
use App\Models\StokMasuk;
use App\Models\Produk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class StokMasukResource extends Resource
{
    protected static ?string $model = StokMasuk::class;

    protected static ?string $navigationIcon = 'fluentui-box-arrow-left-24-o';

    protected static ?string $navigationLabel = 'Stok Masuk';

    protected static ?string $pluralModelLabel = 'Stok Masuk';

    protected static ?string $label = 'Stok Masuk';

    protected static ?string $cluster = Stok::class;

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('produk_id')
                    ->label('Produk')
                    ->relationship('produk', 'nama_produk')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->reactive()
                    // Tampilkan hasil pencarian
                    ->getSearchResultsUsing(function (string $search) {
                        $search = strtolower($search); // ubah input jadi lowercase

                        return Produk::query()
                            ->where(function ($query) use ($search) {
                                $query->whereRaw('LOWER(nama_produk) LIKE ?', ["%{$search}%"])
                                    ->orWhereRaw('LOWER(kode_produk) LIKE ?', ["%{$search}%"])
                                    ->orWhereRaw('LOWER(barcode) LIKE ?', ["%{$search}%"]);
                            })
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(fn ($item) => [
                                $item->id => "{$item->kode_produk} - {$item->barcode} - {$item->nama_produk}"
                            ]);
                    })
                    // Tampilkan saat opsi terpilih (misalnya saat edit data)
                    ->getOptionLabelsUsing(function (array $values) {
                        return Produk::whereIn('id', $values)
                            ->get()
                            ->mapWithKeys(fn ($item) => [
                                $item->id => "{$item->kode_produk} - {$item->barcode} - {$item->nama_produk}"
                            ]);
                    })
                    // Tampilkan saat memilih secara langsung
                    ->getOptionLabelFromRecordUsing(function (Produk $record) {
                        return "{$record->kode_produk} - {$record->barcode} - {$record->nama_produk}";
                    })
                    ->afterStateUpdated(fn ($state, callable $set, callable $get) => static::updateKeterangan($set, $get)),
                Forms\Components\TextInput::make('jumlah')
                    ->minValue(1)
                    ->required()
                    ->numeric()
                    ->reactive()
                    ->afterStateUpdated(fn ($state, callable $set, callable $get) => static::updateKeterangan($set, $get)),
                Forms\Components\DatePicker::make('tanggal_masuk')
                    ->default(now()->format('Y-m-d'))
                    ->required()
                    ->reactive()
                    ->afterStateUpdated(fn ($state, callable $set, callable $get) => static::updateKeterangan($set, $get)),
                Forms\Components\TextInput::make('keterangan')
                    ->maxLength(255)
                    ->helperText('Keterangan otomatis tergenerate dan bisa diubah sesuai kebutuhan.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('produk.nama_produk')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('jumlah')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('sisa_jumlah')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('harga_beli')
                    ->label('Harga Berlaku @item')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tanggal_masuk')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('keterangan')
                    ->searchable(),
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
            ])
            ->actions([
                // Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->latest();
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

    protected static function updateKeterangan(callable $set, callable $get): void
    {
        $produkId = $get('produk_id');
        $jumlah   = $get('jumlah');
        $tanggal  = $get('tanggal_masuk');

        if (!$produkId || !$jumlah || !$tanggal) return;

        $produkNama = Produk::find($produkId)?->nama_produk;
        if (!$produkNama) return;

        $formattedDate = \Carbon\Carbon::parse($tanggal)->format('d/m/Y');
        $kalimat = "Stok masuk {$produkNama} {$jumlah} item pada {$formattedDate}";

        $set('keterangan', $kalimat);
    }


    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStokMasuks::route('/'),
            // 'create' => Pages\CreateStokMasuk::route('/create'),
            // 'edit' => Pages\EditStokMasuk::route('/{record}/edit'),
        ];
    }
}
