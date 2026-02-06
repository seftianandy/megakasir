<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StokKeluarResource\Pages;
use App\Filament\Resources\StokKeluarResource\RelationManagers;
use App\Filament\Clusters\Stok;
use App\Models\StokKeluar;
use App\Models\StokMasuk;
use App\Models\Produk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;

class StokKeluarResource extends Resource
{
    protected static ?string $model = StokKeluar::class;

    protected static ?string $navigationIcon = 'fluentui-box-arrow-up-24-o';

    protected static ?string $navigationLabel = 'Stok Keluar (Rusak dsb)';

    protected static ?string $pluralModelLabel = 'Stok Keluar (Rusak dsb)';

    protected static ?string $label = 'Stok Keluar (Rusak dsb)';
    
    protected static ?string $slug = 'stok-keluar';

    protected static ?string $cluster = Stok::class;

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('stok_masuk_id') // sesuai field database
                    ->label('Pilih Stok Masuk (Opsional)')
                    ->relationship('stokMasuk', 'id') // pastikan kamu punya relasi `stokMasuk()` di model
                    ->options(function () {
                        return StokMasuk::orderByDesc('tanggal_masuk')
                            ->get()
                            ->mapWithKeys(function ($item) {
                                $label = ($item->keterangan ?? 'Tanpa Keterangan')
                                    . ' | Tgl: ' . $item->tanggal_masuk->format('d-m-Y')
                                    . ' | Sisa: ' . $item->sisa_jumlah
                                    . ' | Rp ' . number_format($item->harga_beli, 0);
                                return [$item->id => $label];
                            })
                            ->toArray();
                    })
                    ->searchable()
                    ->preload()
                    ->helperText('Kosongkan untuk menggunakan FIFO otomatis (stok paling lama).')
                    ->columnSpanFull(),
                Forms\Components\Select::make('produk_id')
                    ->label('Produk')
                    ->relationship('produk', 'nama_produk')
                    ->searchable()
                    ->preload()
                    ->required()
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
                    }),
                Forms\Components\TextInput::make('jumlah')
                    ->minValue(1)
                    ->required()
                    ->numeric(),
                Forms\Components\DatePicker::make('tanggal_keluar')
                    ->default(now()->format('Y-m-d'))
                    ->required(),
                Forms\Components\TextInput::make('keterangan')
                    ->placeholder('Keterangan stok keluar, misal: rusak, hilang, dsb')
                    ->maxLength(255)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('produk.nama_produk')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('jumlah')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('harga_beli')
                    ->label('Harga Berlaku @item')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tanggal_keluar')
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

    // public static function canAccess(): bool
    // {
    //     return auth()->user()?->hasRole('admin');
    // }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStokKeluars::route('/'),
            // 'create' => Pages\CreateStokKeluar::route('/create'),
            // 'edit' => Pages\EditStokKeluar::route('/{record}/edit'),
        ];
    }
}
