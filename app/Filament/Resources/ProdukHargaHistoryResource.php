<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProdukHargaHistoryResource\Pages;
use App\Filament\Resources\ProdukHargaHistoryResource\RelationManagers;
use App\Filament\Clusters\DataProduk;
use App\Models\ProdukHargaHistory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Actions\Action;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use Filament\Tables\Columns\TextColumn;

class ProdukHargaHistoryResource extends Resource
{
    protected static ?string $model = ProdukHargaHistory::class;

    protected static ?string $navigationIcon = 'fluentui-history-28-o';

    protected static ?string $navigationLabel = 'Log Perubahan Harga';

    protected static ?string $pluralModelLabel = 'Log Perubahan Harga';

    protected static ?string $label = 'Log Perubahan Harga';

    protected static ?string $slug = 'log-perubahan-harga';

    protected static ?string $cluster = DataProduk::class;

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('produk_id')
                    ->relationship('produk', 'nama_produk')
                    ->required(),
                Forms\Components\TextInput::make('tipe')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('harga')
                    ->required()
                    ->numeric(),
                Forms\Components\DateTimePicker::make('mulai_berlaku'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('mulai_berlaku', 'desc')
            ->deferLoading()
            ->columns([
                Tables\Columns\TextColumn::make('kode')
                    ->label('Kode')
                    ->getStateUsing(function ($record) {
                        $produk = $record->produk;
                        return $produk->barcode ?: ($produk->kode_produk ?? '-');
                    })
                    ->badge()
                    ->color(function ($record): string {
                        return $record->produk->barcode ? 'info' : 'gray';
                    })
                    ->description(function ($record): string {
                        return $record->produk->barcode ? 'Barcode' : 'SKU';
                    })
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->copyable()
                    ->copyMessage('Kode berhasil disalin'),

                Tables\Columns\TextColumn::make('produk.nama_produk')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->weight('medium'),

                Tables\Columns\TextColumn::make('tipe')
                    ->label('Tipe Harga')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'beli' => 'info',
                        'jual' => 'success',
                        default => 'gray',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        'beli' => 'fluentui-arrow-circle-down-28-o',
                        'jual' => 'fluentui-arrow-circle-up-28-o',
                        default => 'fluentui-arrow-circle-down-up-20',
                    })
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('jenis_penjualan')
                    ->label('Jenis Penjualan')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'reguler' => 'Reguler',
                        'eceran_paket' => 'Eceran (Paket)',
                        'eceran_satuan' => 'Eceran (Satuan)',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'reguler' => 'primary',
                        'eceran_paket' => 'warning',
                        'eceran_satuan' => 'success',
                        default => 'gray',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        'reguler' => 'heroicon-o-tag',
                        'eceran_paket' => 'heroicon-o-cube',
                        'eceran_satuan' => 'heroicon-o-squares-2x2',
                        default => 'heroicon-o-question-mark-circle',
                    })
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('nama_satuan_final')
                    ->label('Satuan')
                    ->badge()
                    ->color('info')
                    ->icon('heroicon-o-scale')
                    ->default('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('deskripsi_perubahan')
                    ->label('Deskripsi Lengkap')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),

                Tables\Columns\TextColumn::make('harga')
                    ->label('Harga')
                    ->money('IDR')
                    ->sortable()
                    ->weight('bold')
                    ->color('success'),

                Tables\Columns\TextColumn::make('mulai_berlaku')
                    ->label('Berlaku Sejak')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->description(fn ($record) => $record->mulai_berlaku->diffForHumans())
                    ->icon('heroicon-o-calendar'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dicatat Pada')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diupdate')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // Filter berdasarkan tipe harga
                SelectFilter::make('tipe')
                    ->label('Tipe Harga')
                    ->options([
                        'beli' => 'Harga Beli',
                        'jual' => 'Harga Jual',
                    ])
                    ->indicator('Tipe'),

                // Filter berdasarkan jenis penjualan
                SelectFilter::make('jenis_penjualan')
                    ->label('Jenis Penjualan')
                    ->options([
                        'reguler' => 'Reguler',
                        'eceran_paket' => 'Eceran (Paket)',
                        'eceran_satuan' => 'Eceran (Satuan)',
                    ])
                    ->indicator('Jenis'),

                // Filter berdasarkan produk
                SelectFilter::make('produk_id')
                    ->label('Produk')
                    ->relationship('produk', 'nama_produk')
                    ->searchable()
                    ->preload()
                    ->indicator('Produk'),

                // Filter berdasarkan kategori produk
                SelectFilter::make('kategori')
                    ->label('Kategori Produk')
                    ->relationship('produk.kategoriProduk', 'nama_kategori')
                    ->searchable()
                    ->preload()
                    ->indicator('Kategori'),

                // Filter berdasarkan range tanggal
                Filter::make('dari_tanggal')
                    ->form([
                        Forms\Components\DatePicker::make('dari_tanggal')
                            ->label('Dari Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['dari_tanggal'],
                            fn (Builder $query, $date): Builder => $query->whereDate('mulai_berlaku', '>=', $date),
                        );
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if ($data['dari_tanggal'] ?? null) {
                            return 'Dari: ' . \Carbon\Carbon::parse($data['dari_tanggal'])->format('d M Y');
                        }
                        return null;
                    }),

                Filter::make('sampai_tanggal')
                    ->form([
                        Forms\Components\DatePicker::make('sampai_tanggal')
                            ->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['sampai_tanggal'],
                            fn (Builder $query, $date): Builder => $query->whereDate('mulai_berlaku', '<=', $date),
                        );
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if ($data['sampai_tanggal'] ?? null) {
                            return 'Sampai: ' . \Carbon\Carbon::parse($data['sampai_tanggal'])->format('d M Y');
                        }
                        return null;
                    }),
            ])
            ->filtersLayout(Tables\Enums\FiltersLayout::AboveContent)
            ->filtersFormColumns(6)
            ->persistFiltersInSession()
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->headerActions([
                ExportAction::make('export_all')
                    ->label('Download Semua')
                    ->color('gray')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->exports([
                        ExcelExport::make()
                            ->fromTable()
                            ->withFilename(fn () => 'log-harga-semua-' . now()->format('Y-m-d_His'))
                            ->withWriterType(\Maatwebsite\Excel\Excel::XLSX)
                            ->withColumns([
                                TextColumn::make('produk.kode_produk')
                                    ->label('Kode Produk'),

                                TextColumn::make('produk.nama_produk')
                                    ->label('Nama Produk'),

                                TextColumn::make('tipe')
                                    ->label('Tipe Harga'),

                                TextColumn::make('jenis_penjualan')
                                    ->label('Jenis Penjualan'),

                                TextColumn::make('nama_satuan')
                                    ->label('Satuan'),

                                TextColumn::make('harga')
                                    ->label('Harga'),

                                TextColumn::make('mulai_berlaku')
                                    ->label('Berlaku Sejak'),

                                TextColumn::make('created_at')
                                    ->label('Dicatat Pada'),
                            ])
                    ]),

                // Download dengan Range Tanggal
                Action::make('export_range')
                    ->label('Download Per Periode')
                    ->color('gray')
                    ->icon('heroicon-o-calendar')
                    ->form([
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Dari Tanggal')
                            ->required()
                            ->default(now()->subMonth())
                            ->maxDate(now()),
                        Forms\Components\DatePicker::make('end_date')
                            ->label('Sampai Tanggal')
                            ->required()
                            ->default(now())
                            ->maxDate(now())
                            ->after('start_date'),
                        Forms\Components\Select::make('filter_tipe')
                            ->label('Filter Tipe (Opsional)')
                            ->options([
                                'all' => 'Semua Tipe',
                                'beli' => 'Harga Beli Saja',
                                'jual' => 'Harga Jual Saja',
                            ])
                            ->default('all'),
                        Forms\Components\Select::make('filter_jenis')
                            ->label('Filter Jenis (Opsional)')
                            ->options([
                                'all' => 'Semua Jenis',
                                'reguler' => 'Reguler Saja',
                                'eceran_paket' => 'Eceran Paket Saja',
                                'eceran_satuan' => 'Eceran Satuan Saja',
                            ])
                            ->default('all'),
                    ])
                    ->action(function (array $data) {
                        $query = ProdukHargaHistory::query()
                            ->whereBetween('mulai_berlaku', [
                                $data['start_date'],
                                \Carbon\Carbon::parse($data['end_date'])->endOfDay(),
                            ]);

                        // Apply tipe filter
                        if ($data['filter_tipe'] !== 'all') {
                            $query->where('tipe', $data['filter_tipe']);
                        }

                        // Apply jenis filter
                        if ($data['filter_jenis'] !== 'all') {
                            $query->where('jenis_penjualan', $data['filter_jenis']);
                        }

                        $records = $query->with(['produk'])->orderBy('mulai_berlaku', 'desc')->get();

                        $filename = 'log-harga-' .
                            \Carbon\Carbon::parse($data['start_date'])->format('Ymd') . '-' .
                            \Carbon\Carbon::parse($data['end_date'])->format('Ymd') . '.xlsx';

                        return response()->streamDownload(function () use ($records) {
                            $handle = fopen('php://output', 'w');

                            // Header
                            fputcsv($handle, [
                                'Kode Produk',
                                'Nama Produk',
                                'Tipe Harga',
                                'Jenis Penjualan',
                                'Satuan',
                                'Harga',
                                'Berlaku Sejak',
                                'Dicatat Pada',
                            ]);

                            // Data
                            foreach ($records as $record) {
                                fputcsv($handle, [
                                    $record->produk->kode_produk ?? '-',
                                    $record->produk->nama_produk ?? '-',
                                    ucfirst($record->tipe),
                                    match ($record->jenis_penjualan) {
                                        'reguler' => 'Reguler',
                                        'eceran_paket' => 'Eceran (Paket)',
                                        'eceran_satuan' => 'Eceran (Satuan)',
                                        default => $record->jenis_penjualan,
                                    },
                                    $record->nama_satuan ?? '-',
                                    $record->harga,
                                    $record->mulai_berlaku->format('d/m/Y H:i'),
                                    $record->created_at->format('d/m/Y H:i'),
                                ]);
                            }

                            fclose($handle);
                        }, $filename);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->label('Download Data Terpilih')
                        ->exports([
                            ExcelExport::make()
                                ->fromTable()
                                ->withFilename(fn () => 'log-harga-terpilih-' . date('Y-m-d_His'))
                                ->withWriterType(\Maatwebsite\Excel\Excel::XLSX)
                        ]),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function canCreate(): bool
    {
        return false; // Disable manual creation
    }

    public static function canEdit($record): bool
    {
        return false; // Disable edit
    }

    public static function canDelete($record): bool
    {
        return false; // Disable delete
    }

    // public static function canAccess(): bool
    // {
    //     return auth()->user()?->hasRole('admin');
    // }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProdukHargaHistories::route('/'),
        ];
    }
}
