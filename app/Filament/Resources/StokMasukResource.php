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
use Illuminate\Database\Eloquent\Collection;
use Filament\Notifications\Notification;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;

class StokMasukResource extends Resource
{
    protected static ?string $model = StokMasuk::class;

    protected static ?string $navigationIcon = 'fluentui-box-arrow-left-24-o';

    protected static ?string $navigationLabel = 'Stok Masuk';

    protected static ?string $pluralModelLabel = 'Stok Masuk';

    protected static ?string $label = 'Stok Masuk';

    protected static ?string $slug = 'stok-masuk';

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
                        $search = strtolower($search);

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
                    ->getOptionLabelsUsing(function (array $values) {
                        return Produk::whereIn('id', $values)
                            ->get()
                            ->mapWithKeys(fn ($item) => [
                                $item->id => "{$item->kode_produk} - {$item->barcode} - {$item->nama_produk}"
                            ]);
                    })
                    ->getOptionLabelFromRecordUsing(function (Produk $record) {
                        return "{$record->kode_produk} - {$record->barcode} - {$record->nama_produk}";
                    })
                    ->afterStateUpdated(fn ($state, callable $set, callable $get) => static::updateKeterangan($set, $get)),
                Forms\Components\TextInput::make('jumlah')
                    ->minValue(1)
                    ->required()
                    ->numeric()
                    ->reactive()
                    ->debounce(500)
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
            ->deferLoading()
            ->modifyQueryUsing(fn ($query) => $query->with([
                'produk.hargaEceran.satuanPaket',
                'produk.hargaEceran.satuanEceran',
                'produk.kategoriProduk',
                'satuan',
                'user',
            ]))
            ->columns([
                Tables\Columns\TextColumn::make('produk.kode_produk')
                    ->label('Kode Produk')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('produk.nama_produk')
                    ->label('Nama Produk')
                    ->description(fn ($record) => $record->produk?->trashed() ? '(Produk telah dihapus)' : null)
                    ->color(fn ($record) => $record->produk?->trashed() ? 'danger' : null)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('produk.kategoriProduk.nama_kategori')
                    ->label('Kategori')
                    ->badge()
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->color('info'),

                // ========================================
                // KOLOM JUMLAH (Input awal dari admin)
                // ========================================
                Tables\Columns\TextColumn::make('jumlah')
                    ->label('Jumlah Masuk')
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(function (StokMasuk $record): string {
                        $produk = $record->produk;

                        if (!$produk) {
                            return number_format($record->jumlah, 0, ',', '.');
                        }

                        if (!$produk->has_harga_eceran) {
                            $satuan = $record->satuan->nama_satuan ?? $produk->satuanProduk->nama_satuan ?? 'unit';
                            return number_format($record->jumlah, 0, ',', '.') . ' ' . $satuan;
                        }

                        $satuan = $record->satuan->nama_satuan ?? 'unit';
                        return number_format($record->jumlah, 0, ',', '.') . ' ' . $satuan;
                    })
                    ->description(function (StokMasuk $record): ?string {
                        $produk = $record->produk;

                        if (!$produk || !$produk->has_harga_eceran) {
                            return null;
                        }

                        if ($record->jumlah_terkecil && $record->jumlah_terkecil > 0) {
                            $hargaEceran = $produk->hargaEceran()->where('is_active', true)->first();
                            if ($hargaEceran) {
                                $satuanEceran = $hargaEceran->satuanEceran->nama_satuan ?? 'pcs';
                                return "= " . number_format($record->jumlah_terkecil, 0, ',', '.') . " {$satuanEceran}";
                            }
                        }

                        return null;
                    }),

                // ========================================
                // KOLOM SISA JUMLAH (Sisa stok FIFO)
                // ========================================
                Tables\Columns\TextColumn::make('sisa_jumlah')
                    ->label('Sisa Stok')
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(function (StokMasuk $record): string {
                        $produk = $record->produk;

                        if (!$produk) {
                            return number_format($record->sisa_jumlah ?? 0, 0, ',', '.');
                        }

                        if (!$produk->has_harga_eceran) {
                            $satuan = $record->satuan->nama_satuan ?? $produk->satuanProduk->nama_satuan ?? 'unit';
                            return number_format($record->sisa_jumlah ?? 0, 0, ',', '.') . ' ' . $satuan;
                        }

                        $hargaEceran = $produk->hargaEceran()->where('is_active', true)->first();

                        if (!$hargaEceran || !$record->sisa_terkecil) {
                            return '0';
                        }

                        $satuanPaket = $hargaEceran->satuanPaket->nama_satuan ?? 'Pack';
                        $satuanEceran = $hargaEceran->satuanEceran->nama_satuan ?? 'Pcs';
                        $jumlahPerPaket = $hargaEceran->jumlah_per_paket ?? 1;

                        $sisaTerkecil = $record->sisa_terkecil;
                        $jumlahPaket = floor($sisaTerkecil / $jumlahPerPaket);
                        $sisaEceran = $sisaTerkecil % $jumlahPerPaket;

                        if ($jumlahPaket > 0 && $sisaEceran > 0) {
                            return "{$jumlahPaket} {$satuanPaket} + {$sisaEceran} {$satuanEceran}";
                        } elseif ($jumlahPaket > 0) {
                            return "{$jumlahPaket} {$satuanPaket}";
                        } else {
                            return "{$sisaEceran} {$satuanEceran}";
                        }
                    })
                    ->description(function (StokMasuk $record): ?string {
                        $produk = $record->produk;

                        if (!$produk || !$produk->has_harga_eceran) {
                            return null;
                        }

                        if ($record->sisa_terkecil && $record->sisa_terkecil > 0) {
                            $hargaEceran = $produk->hargaEceran()->where('is_active', true)->first();
                            if ($hargaEceran) {
                                $satuanEceran = $hargaEceran->satuanEceran->nama_satuan ?? 'pcs';
                                return "Total: " . number_format($record->sisa_terkecil, 0, ',', '.') . " {$satuanEceran}";
                            }
                        }

                        return null;
                    })
                    ->badge()
                    ->color(function (StokMasuk $record): string {
                        $sisa = $record->sisa_terkecil ?? $record->sisa_jumlah ?? 0;
                        $total = $record->jumlah_terkecil ?? $record->jumlah ?? 1;

                        if ($sisa <= 0) {
                            return 'danger'; // Habis
                        } elseif ($sisa <= $total * 0.3) {
                            return 'warning'; // Kurang dari 30%
                        }

                        return 'success'; // Masih banyak
                    }),

                Tables\Columns\TextColumn::make('persentase_sisa')
                    ->label('% Tersisa')
                    ->alignCenter()
                    ->toggleable()
                    ->state(function (StokMasuk $record): string {
                        $sisa = $record->sisa_terkecil ?? $record->sisa_jumlah ?? 0;
                        $total = $record->jumlah_terkecil ?? $record->jumlah ?? 1;

                        $persentase = ($total > 0) ? ($sisa / $total) * 100 : 0;

                        return number_format($persentase, 1) . '%';
                    })
                    ->badge()
                    ->color(function (StokMasuk $record): string {
                        $sisa = $record->sisa_terkecil ?? $record->sisa_jumlah ?? 0;
                        $total = $record->jumlah_terkecil ?? $record->jumlah ?? 1;

                        $persentase = ($total > 0) ? ($sisa / $total) * 100 : 0;

                        if ($persentase <= 0) return 'danger';
                        if ($persentase <= 30) return 'warning';
                        if ($persentase <= 70) return 'info';
                        return 'success';
                    }),

                Tables\Columns\TextColumn::make('harga_beli')
                    ->label('Harga @item')
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('total_nilai')
                    ->label('Total Nilai')
                    ->state(function (StokMasuk $record): float {
                        return ($record->harga_beli ?? 0) * ($record->jumlah ?? 0);
                    })
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('tanggal_masuk')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(),

                // Tables\Columns\TextColumn::make('user.name')
                //     ->label('Diinput Oleh')
                //     ->searchable()
                //     ->sortable()
                //     ->toggleable()
                //     ->icon('heroicon-o-user'),

                Tables\Columns\TextColumn::make('keterangan')
                    ->searchable()
                    ->limit(40)
                    ->tooltip(fn ($record) => $record->keterangan)
                    ->toggleable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diupdate')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),

                // Filter berdasarkan status sisa stok
                SelectFilter::make('status_sisa')
                    ->label('Status Sisa Stok')
                    ->options([
                        'habis' => 'Habis (0%)',
                        'kritis' => 'Kritis (< 30%)',
                        'sedang' => 'Sedang (30-70%)',
                        'banyak' => 'Banyak (> 70%)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (!isset($data['value'])) {
                            return $query;
                        }

                        return $query->where(function ($q) use ($data) {
                            $q->whereHas('produk', function ($produkQuery) use ($data) {
                                // Filter untuk produk dengan eceran
                                $produkQuery->where('has_harga_eceran', true);

                                return match ($data['value']) {
                                    'habis' => $produkQuery->where('sisa_terkecil', '<=', 0),
                                    'kritis' => $produkQuery->whereRaw('sisa_terkecil > 0 AND sisa_terkecil <= (jumlah_terkecil * 0.3)'),
                                    'sedang' => $produkQuery->whereRaw('sisa_terkecil > (jumlah_terkecil * 0.3) AND sisa_terkecil <= (jumlah_terkecil * 0.7)'),
                                    'banyak' => $produkQuery->whereRaw('sisa_terkecil > (jumlah_terkecil * 0.7)'),
                                    default => $produkQuery,
                                };
                            })->orWhereHas('produk', function ($produkQuery) use ($data) {
                                // Filter untuk produk tanpa eceran
                                $produkQuery->where('has_harga_eceran', false);

                                return match ($data['value']) {
                                    'habis' => $produkQuery->where('sisa_jumlah', '<=', 0),
                                    'kritis' => $produkQuery->whereRaw('sisa_jumlah > 0 AND sisa_jumlah <= (jumlah * 0.3)'),
                                    'sedang' => $produkQuery->whereRaw('sisa_jumlah > (jumlah * 0.3) AND sisa_jumlah <= (jumlah * 0.7)'),
                                    'banyak' => $produkQuery->whereRaw('sisa_jumlah > (jumlah * 0.7)'),
                                    default => $produkQuery,
                                };
                            });
                        });
                    })
                    ->indicator('Status Sisa'),

                // Filter berdasarkan kategori produk
                SelectFilter::make('kategori')
                    ->label('Kategori Produk')
                    ->relationship('produk.kategoriProduk', 'nama_kategori')
                    ->searchable()
                    ->preload()
                    ->indicator('Kategori'),

                // Filter berdasarkan produk dengan penjualan eceran
                TernaryFilter::make('has_harga_eceran')
                    ->label('Penjualan Eceran')
                    ->placeholder('Semua Produk')
                    ->trueLabel('Produk Eceran')
                    ->falseLabel('Produk Reguler')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('produk', fn ($q) => $q->where('has_harga_eceran', true)),
                        false: fn (Builder $query) => $query->whereHas('produk', fn ($q) => $q->where('has_harga_eceran', false)),
                    )
                    ->indicator('Tipe Penjualan'),

                // Filter berdasarkan tanggal mulai
                Filter::make('dari_tanggal')
                    ->form([
                        Forms\Components\DatePicker::make('dari_tanggal')
                            ->label('Dari Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['dari_tanggal'],
                            fn (Builder $query, $date): Builder => $query->whereDate('tanggal_masuk', '>=', $date),
                        );
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if ($data['dari_tanggal'] ?? null) {
                            return 'Dari: ' . \Carbon\Carbon::parse($data['dari_tanggal'])->format('d M Y');
                        }
                        return null;
                    }),

                // Filter berdasarkan tanggal akhir
                Filter::make('sampai_tanggal')
                    ->form([
                        Forms\Components\DatePicker::make('sampai_tanggal')
                            ->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['sampai_tanggal'],
                            fn (Builder $query, $date): Builder => $query->whereDate('tanggal_masuk', '<=', $date),
                        );
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if ($data['sampai_tanggal'] ?? null) {
                            return 'Sampai: ' . \Carbon\Carbon::parse($data['sampai_tanggal'])->format('d M Y');
                        }
                        return null;
                    }),

                // Filter berdasarkan user
                // SelectFilter::make('user_id')
                //     ->label('Diinput Oleh')
                //     ->relationship('user', 'name')
                //     ->searchable()
                //     ->preload()
                //     ->indicator('User'),
            ])
            ->filtersLayout(Tables\Enums\FiltersLayout::AboveContent)
            ->filtersFormColumns(6)
            ->persistFiltersInSession()
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('update_data_otomatis')
                        ->label('Update Data Otomatis')
                        ->icon('heroicon-o-arrow-path')
                        ->color('primary')
                        ->requiresConfirmation()
                        ->modalHeading('Update Data Otomatis')
                        ->modalDescription('Apakah Anda yakin ingin mengupdate sisa jumlah, harga berlaku @item, dan keterangan untuk data terpilih? Hanya data dengan sisa jumlah kosong yang akan diupdate.')
                        ->modalSubmitActionLabel('Ya, Update')
                        ->action(function (Collection $records) {
                            $successCount = 0;
                            $failedCount = 0;
                            $skippedCount = 0;

                            foreach ($records as $stokMasuk) {
                                try {
                                    if (!is_null($stokMasuk->sisa_jumlah)) {
                                        $skippedCount++;
                                        continue;
                                    }

                                    $produk = Produk::find($stokMasuk->produk_id);

                                    if (!$produk) {
                                        $failedCount++;
                                        continue;
                                    }

                                    $stokMasuk->sisa_jumlah = $stokMasuk->jumlah;
                                    $stokMasuk->harga_beli = $produk->harga_beli;

                                    $formattedDate = \Carbon\Carbon::parse($stokMasuk->tanggal_masuk)->format('d/m/Y');
                                    $stokMasuk->keterangan = "Stok masuk {$produk->nama_produk} {$stokMasuk->jumlah} item pada {$formattedDate}";

                                    $stokMasuk->save();
                                    $successCount++;
                                } catch (\Exception $e) {
                                    $failedCount++;
                                }
                            }

                            if ($successCount > 0) {
                                Notification::make()
                                    ->title('Berhasil Update Data')
                                    ->body("{$successCount} data berhasil diupdate.")
                                    ->success()
                                    ->send();
                            }

                            if ($skippedCount > 0) {
                                Notification::make()
                                    ->title('Data Dilewati')
                                    ->body("{$skippedCount} data dilewati karena sisa jumlah sudah terisi.")
                                    ->info()
                                    ->send();
                            }

                            if ($failedCount > 0) {
                                Notification::make()
                                    ->title('Sebagian Data Gagal')
                                    ->body("{$failedCount} data gagal diupdate.")
                                    ->warning()
                                    ->send();
                            }
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('tanggal_masuk', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['produk' => function ($query) {
                $query->withTrashed();
            }])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->latest();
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
        ];
    }
}
