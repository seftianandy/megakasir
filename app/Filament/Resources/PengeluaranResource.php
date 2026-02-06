<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PengeluaranResource\Pages;
use App\Models\Pengeluaran;
use App\Models\KategoriPengeluaran;
use App\Filament\Clusters\Keuangan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PengeluaranResource extends Resource
{
    protected static ?string $model = Pengeluaran::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-up-circle';
    protected static ?string $cluster = Keuangan::class;
    protected static ?string $navigationLabel = 'Pengeluaran';
    protected static ?string $pluralModelLabel = 'Pengeluaran';
    protected static ?string $modelLabel = 'Pengeluaran';
    protected static ?string $slug = 'pengeluaran';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Pengeluaran')
                    ->schema([
                        Forms\Components\Select::make('kategori_pengeluaran_id')
                            ->label('Kategori')
                            ->relationship('kategori', 'nama_kategori', fn (Builder $query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('nama_kategori')
                                    ->label('Nama Kategori')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\Textarea::make('deskripsi')
                                    ->label('Deskripsi')
                                    ->rows(2),
                                Forms\Components\Toggle::make('is_active')
                                    ->label('Aktif')
                                    ->default(true),
                            ])
                            ->helperText('Pilih kategori pengeluaran'),

                        Forms\Components\DatePicker::make('tanggal_pengeluaran')
                            ->label('Tanggal')
                            ->required()
                            ->native(false)
                            ->maxDate(now())
                            ->default(now()),

                        Forms\Components\TextInput::make('jumlah_pengeluaran')
                            ->label('Jumlah')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->step(1000)
                            ->currencyMask(thousandSeparator: '.', decimalSeparator: ',', precision: 0),
                    ])->columns(3),

                Forms\Components\Section::make('Detail & Dokumentasi')
                    ->schema([
                        Forms\Components\TextInput::make('nama_pengeluaran')
                            ->label('Nama/Keperluan')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Bayar listrik, Gaji karyawan, dll'),

                        Forms\Components\Textarea::make('deskripsi')
                            ->label('Deskripsi/Keterangan')
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder('Masukkan detail pengeluaran...'),

                        Forms\Components\FileUpload::make('bukti_pengeluaran')
                            ->label('Bukti/Nota')
                            ->image()
                            ->directory('pengeluaran-bukti')
                            ->maxSize(2048)
                            ->helperText('Upload foto/scan bukti pengeluaran (max 2MB)')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Informasi Sistem')
                    ->schema([
                        Forms\Components\Placeholder::make('tipe_info')
                            ->label('Tipe Pengeluaran')
                            ->content(function ($record) {
                                if (!$record) return '💼 Operasional';

                                if ($record->stok_masuk_id) {
                                    return '🛒 Pembelian Stok (Otomatis dari StokMasuk #' . $record->stok_masuk_id . ')';
                                } elseif ($record->stok_keluar_id) {
                                    return '📦 Stok Keluar (Otomatis dari StokKeluar #' . $record->stok_keluar_id . ')';
                                } else {
                                    return '💼 Operasional';
                                }
                            }),

                        Forms\Components\Placeholder::make('created_info')
                            ->label('Dibuat')
                            ->content(fn ($record) => $record ?
                                $record->created_at->format('d/m/Y H:i') . ' oleh ' . ($record->user->name ?? '-')
                                : '-')
                            ->visible(fn ($record) => $record !== null),

                        Forms\Components\Placeholder::make('updated_info')
                            ->label('Terakhir Diupdate')
                            ->content(fn ($record) => $record ?
                                $record->updated_at->format('d/m/Y H:i')
                                : '-')
                            ->visible(fn ($record) => $record !== null),
                    ])
                    ->columns(3)
                    ->hidden(fn ($record) => $record === null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('tipe')
                    ->label('Tipe')
                    ->getStateUsing(function ($record) {
                        if ($record->stok_keluar_id) {
                            return 'Stok Keluar';
                        }

                        if ($record->stok_masuk_id) {
                            return 'Pembelian Stok';
                        }

                        return 'Operasional';
                    })
                    ->badge()
                    ->color(function ($record) {
                        if ($record->stok_keluar_id) {
                            return 'danger';
                        }

                        if ($record->stok_masuk_id) {
                            return 'warning';
                        }

                        return 'info';
                    })
                    ->icon(function ($record) {
                        if ($record->stok_keluar_id) {
                            return 'heroicon-o-archive-box-x-mark';
                        }

                        if ($record->stok_masuk_id) {
                            return 'heroicon-o-shopping-cart';
                        }

                        return 'heroicon-o-briefcase';
                    })
                    ->sortable(
                        query: function (Builder $query, string $direction): Builder {
                            return $query->orderByRaw(
                                "CASE
                                    WHEN stok_keluar_id IS NOT NULL THEN 1
                                    WHEN stok_masuk_id IS NOT NULL THEN 2
                                    ELSE 3
                                END {$direction}"
                            );
                        }
                    ),

                Tables\Columns\TextColumn::make('kategori.nama_kategori')
                    ->label('Kategori')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable()
                    ->default('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('nama_pengeluaran')
                    ->label('Nama/Keperluan')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 30) {
                            return null;
                        }
                        return $state;
                    }),

                Tables\Columns\TextColumn::make('jumlah')
                    ->label('Jumlah')
                    ->formatStateUsing(fn ($record) => 'Rp ' . number_format($record->jumlah, 0, ',', '.'))
                    ->sortable()
                    ->summarize([
                        Tables\Columns\Summarizers\Sum::make()
                            ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                            ->label('Total'),
                    ]),

                Tables\Columns\TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->limit(40)
                    ->searchable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                Tables\Columns\ImageColumn::make('bukti_pengeluaran')
                    ->label('Bukti')
                    ->circular()
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Dibuat Oleh')
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->defaultSort('tanggal_pengeluaran', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('kategori_pengeluaran_id')
                    ->label('Kategori')
                    ->relationship('kategori', 'nama_kategori')
                    ->preload()
                    ->multiple(),

                Tables\Filters\SelectFilter::make('tipe')
                    ->label('Tipe Pengeluaran')
                    ->options([
                        'operasional' => '💼 Operasional',
                        'pembelian' => '🛒 Pembelian Stok',
                        'stok_keluar' => '📦 Stok Keluar',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if ($data['value'] === 'operasional') {
                            return $query->operasional();
                        }
                        if ($data['value'] === 'pembelian') {
                            return $query->pembelian();
                        }
                        if ($data['value'] === 'stok_keluar') {
                            return $query->stokKeluar();
                        }
                        return $query;
                    }),

                Tables\Filters\Filter::make('tanggal')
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
                            ->when($data['dari'], fn (Builder $query, $date) =>
                                $query->where(function ($q) use ($date) {
                                    $q->whereDate('tanggal_pengeluaran', '>=', $date)
                                      ->orWhereDate('tanggal', '>=', $date);
                                })
                            )
                            ->when($data['sampai'], fn (Builder $query, $date) =>
                                $query->where(function ($q) use ($date) {
                                    $q->whereDate('tanggal_pengeluaran', '<=', $date)
                                      ->orWhereDate('tanggal', '<=', $date);
                                })
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['dari'] ?? null) {
                            $indicators[] = Tables\Filters\Indicator::make('Dari: ' . \Carbon\Carbon::parse($data['dari'])->format('d/m/Y'))
                                ->removeField('dari');
                        }

                        if ($data['sampai'] ?? null) {
                            $indicators[] = Tables\Filters\Indicator::make('Sampai: ' . \Carbon\Carbon::parse($data['sampai'])->format('d/m/Y'))
                                ->removeField('sampai');
                        }

                        return $indicators;
                    }),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn (Pengeluaran $record) => $record->stok_masuk_id === null && $record->stok_keluar_id === null), // Hanya operasional yang bisa edit
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Pengeluaran $record) => $record->stok_masuk_id === null && $record->stok_keluar_id === null), // Hanya operasional yang bisa hapus
                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->icon('heroicon-o-plus')
                    ->label('Tambah Pengeluaran'),
            ])
            ->emptyStateHeading('Belum ada data pengeluaran')
            ->emptyStateDescription('Mulai catat pengeluaran operasional toko Anda')
            ->emptyStateIcon('heroicon-o-arrow-up-circle');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->latest('tanggal_pengeluaran');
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
            'index' => Pages\ListPengeluarans::route('/'),
            'create' => Pages\CreatePengeluaran::route('/create'),
            'edit' => Pages\EditPengeluaran::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::operasional()->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }
}
