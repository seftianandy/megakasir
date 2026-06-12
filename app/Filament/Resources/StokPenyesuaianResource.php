<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StokPenyesuaianResource\Pages;
use App\Filament\Clusters\Stok;
use App\Models\StokPenyesuaian;
use App\Models\Produk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class StokPenyesuaianResource extends Resource
{
    protected static ?string $model = StokPenyesuaian::class;

    protected static ?string $navigationIcon = 'fluentui-box-edit-24-o';

    protected static ?string $navigationLabel = 'Penyesuaian Stok / Opname';

    protected static ?string $pluralModelLabel = 'Penyesuaian Stok / Opname';

    protected static ?string $label = 'Penyesuaian Stok / Opname';

    protected static ?string $slug = 'penyesuaian-stok';

    protected static ?string $cluster = Stok::class;

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Penyesuaian')
                    ->description('Input data stok opname untuk penyesuaian stok')
                    ->schema([
                        Forms\Components\Select::make('produk_id')
                            ->label('Produk')
                            ->options(Produk::pluck('nama_produk', 'id'))
                            ->searchable()
                            ->required()
                            ->live()
                            ->disabled(fn ($operation) => $operation === 'edit')
                            ->dehydrated()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state) {
                                    $produk = Produk::find($state);
                                    if ($produk) {
                                        $set('stok_sistem', $produk->stok);
                                    }
                                }
                            })
                            ->helperText(fn ($operation) =>
                                $operation === 'edit'
                                    ? '⚠️ Produk tidak dapat diubah setelah penyesuaian dibuat'
                                    : 'Pilih produk yang akan disesuaikan stoknya'
                            ),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('stok_sistem')
                                    ->label('Stok Sistem')
                                    ->numeric()
                                    ->required()
                                    ->disabled()
                                    ->dehydrated()
                                    ->helperText('Stok yang tercatat di sistem'),

                                Forms\Components\TextInput::make('stok_fisik')
                                    ->label('Stok Fisik (Hasil Opname)')
                                    ->numeric()
                                    ->required()
                                    ->disabled(fn ($operation) => $operation === 'edit')
                                    ->dehydrated()
                                    ->live()
                                    ->debounce(250)
                                    ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                                        $stokSistem = $get('stok_sistem') ?? 0;
                                        $stokFisik = $state ?? 0;
                                        $selisih = $stokFisik - $stokSistem;
                                        $set('selisih', $selisih);
                                    })
                                    ->helperText(fn ($operation) =>
                                        $operation === 'edit'
                                            ? '⚠️ Stok tidak dapat diubah. Buat penyesuaian baru jika perlu koreksi.'
                                            : 'Jumlah stok hasil penghitungan fisik'
                                    ),
                            ]),

                        Forms\Components\TextInput::make('selisih')
                            ->label('Selisih')
                            ->numeric()
                            ->disabled()
                            ->dehydrated()
                            ->prefix(fn ($state) => $state > 0 ? '+' : '')
                            ->helperText(fn ($state) =>
                                $state > 0
                                    ? '✅ Kelebihan stok (akan ditambahkan)'
                                    : ($state < 0
                                        ? '⚠️ Kekurangan stok (akan dikurangi)'
                                        : 'Tidak ada selisih')
                            ),

                        Forms\Components\DatePicker::make('tanggal_penyesuaian')
                            ->label('Tanggal Penyesuaian')
                            ->required()
                            ->default(now())
                            ->native(false)
                            ->disabled(fn ($operation) => $operation === 'edit')
                            ->dehydrated()
                            ->maxDate(now())
                            ->helperText(fn ($operation) =>
                                $operation === 'edit'
                                    ? '⚠️ Tanggal tidak dapat diubah'
                                    : 'Tanggal pelaksanaan stock opname'
                            ),

                        Forms\Components\Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->rows(3)
                            ->placeholder('Contoh: Stok opname rutin bulanan, ditemukan barang rusak, dll.')
                            ->helperText('✅ Hanya keterangan yang dapat diubah setelah penyesuaian dibuat'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tanggal_penyesuaian')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('produk.nama_produk')
                    ->label('Produk')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => $record->produk->kode_produk ?? '-'),

                Tables\Columns\TextColumn::make('produk.kategoriProduk.nama_kategori')
                    ->label('Kategori')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('stok_sistem')
                    ->label('Stok Sistem')
                    ->alignCenter()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('stok_fisik')
                    ->label('Stok Fisik')
                    ->alignCenter()
                    ->sortable()
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('selisih')
                    ->label('Selisih')
                    ->alignCenter()
                    ->sortable()
                    ->badge()
                    ->formatStateUsing(fn ($state) => ($state > 0 ? '+' : '') . $state)
                    ->color(fn ($state) =>
                        $state > 0 ? 'success' :
                        ($state < 0 ? 'danger' : 'gray')
                    ),

                Tables\Columns\TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->limit(50)
                    ->searchable()
                    ->toggleable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('User')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('tanggal_penyesuaian', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('produk_id')
                    ->label('Produk')
                    ->options(Produk::pluck('nama_produk', 'id'))
                    ->searchable(),

                Tables\Filters\Filter::make('tanggal_penyesuaian')
                    ->form([
                        Forms\Components\DatePicker::make('dari')
                            ->label('Dari Tanggal')
                            ->native(false),
                        Forms\Components\DatePicker::make('sampai')
                            ->label('Sampai Tanggal')
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['dari'],
                                fn (Builder $query, $date): Builder => $query->whereDate('tanggal_penyesuaian', '>=', $date),
                            )
                            ->when(
                                $data['sampai'],
                                fn (Builder $query, $date): Builder => $query->whereDate('tanggal_penyesuaian', '<=', $date),
                            );
                    }),

                Tables\Filters\SelectFilter::make('tipe_selisih')
                    ->label('Tipe Selisih')
                    ->options([
                        'kelebihan' => 'Kelebihan (+)',
                        'kekurangan' => 'Kekurangan (-)',
                        'sesuai' => 'Sesuai (0)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (!isset($data['value'])) return $query;

                        return match($data['value']) {
                            'kelebihan' => $query->where('selisih', '>', 0),
                            'kekurangan' => $query->where('selisih', '<', 0),
                            'sesuai' => $query->where('selisih', '=', 0),
                            default => $query,
                        };
                    }),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn ($record) => !$record->trashed() && now()->diffInDays($record->tanggal_penyesuaian) <= 7)
                    ->tooltip(fn ($record) => now()->diffInDays($record->tanggal_penyesuaian) > 7
                        ? 'Data sudah terkunci (> 7 hari)'
                        : 'Edit keterangan'),
                Tables\Actions\DeleteAction::make()
                    ->before(function ($record) {
                        // Validasi: tidak bisa hapus jika sudah lama
                        $daysDiff = now()->diffInDays($record->tanggal_penyesuaian);
                        if ($daysDiff > 7) {
                            Notification::make()
                                ->title('Tidak dapat menghapus!')
                                ->body('Penyesuaian stok yang sudah lebih dari 7 hari tidak dapat dihapus.')
                                ->danger()
                                ->send();

                            return false;
                        }
                    }),
                Tables\Actions\RestoreAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada data penyesuaian stok')
            ->emptyStateDescription('Mulai dengan membuat penyesuaian stok pertama Anda')
            ->emptyStateIcon('heroicon-o-cube');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->latest('tanggal_penyesuaian');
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
            'index' => Pages\ListStokPenyesuaians::route('/'),
            'create' => Pages\CreateStokPenyesuaian::route('/create'),
            'view' => Pages\ViewStokPenyesuaian::route('/{record}'),
            'edit' => Pages\EditStokPenyesuaian::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        // Badge jumlah penyesuaian bulan ini
        return static::getModel()::whereMonth('tanggal_penyesuaian', now()->month)
            ->whereYear('tanggal_penyesuaian', now()->year)
            ->count();
    }
}
