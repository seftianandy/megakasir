<?php

namespace App\Filament\Resources;

use App\Filament\Clusters\Keuangan;
use App\Filament\Resources\PembayaranKasbonResource\Pages;
use App\Models\MetodePembayaran;
use App\Models\Pelanggan;
use App\Models\PembayaranKasbon;
use App\Models\Transaksi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PembayaranKasbonResource extends Resource
{
    protected static ?string $model = PembayaranKasbon::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $cluster = Keuangan::class;

    protected static ?string $navigationLabel = 'Pembayaran Kasbon';

    protected static ?string $modelLabel = 'Pembayaran Kasbon';

    protected static ?string $pluralModelLabel = 'Pembayaran Kasbon';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Pembayaran')
                    ->schema([
                        Forms\Components\Select::make('pelanggan_id')
                            ->label('Pelanggan')
                            ->options(
                                Pelanggan::where('saldo_kasbon', '>', 0)
                                    ->orderBy('nama')
                                    ->get()
                                    ->mapWithKeys(fn ($p) => [
                                        $p->id => $p->nama . ' (Piutang: Rp ' . number_format($p->saldo_kasbon, 0, ',', '.') . ')',
                                    ])
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('transaksi_id', null)),

                        Forms\Components\Select::make('transaksi_id')
                            ->label('Transaksi Kasbon')
                            ->options(function (Forms\Get $get) {
                                $pelangganId = $get('pelanggan_id');
                                if (!$pelangganId) return [];

                                return Transaksi::where('pelanggan_id', $pelangganId)
                                    ->kasbon()
                                    ->orderBy('tanggal_transaksi', 'desc')
                                    ->get()
                                    ->mapWithKeys(fn ($t) => [
                                        $t->id => $t->nota_transaksi
                                            . ' | Tagihan: Rp ' . number_format($t->getGrandTotalValue(), 0, ',', '.')
                                            . ' | Sisa: Rp ' . number_format($t->sisa_pembayaran, 0, ',', '.'),
                                    ]);
                            })
                            ->searchable()
                            ->required()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state) {
                                    $transaksi = Transaksi::find($state);
                                    if ($transaksi) {
                                        $set('jumlah_bayar', (int) $transaksi->sisa_pembayaran);
                                    }
                                }
                            })
                            ->helperText('Pilih pelanggan terlebih dahulu untuk melihat daftar kasbon'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Detail Pembayaran')
                    ->schema([
                        Forms\Components\Placeholder::make('info_sisa')
                            ->label('Sisa Tagihan Transaksi')
                            ->content(function (Forms\Get $get) {
                                $transaksiId = $get('transaksi_id');
                                if (!$transaksiId) return 'Pilih transaksi terlebih dahulu';
                                $transaksi = Transaksi::find($transaksiId);
                                return $transaksi
                                    ? 'Rp ' . number_format($transaksi->sisa_pembayaran, 0, ',', '.')
                                    : '-';
                            }),

                        Forms\Components\TextInput::make('jumlah_bayar')
                            ->label('Jumlah Dibayar')
                            ->prefix('Rp')
                            ->currencyMask(thousandSeparator: ',', decimalSeparator: '.', precision: 0)
                            ->required()
                            ->minValue(1)
                            ->helperText('Dapat diisi sebagian dari total sisa tagihan'),

                        Forms\Components\Select::make('metode_pembayaran_id')
                            ->label('Metode Pembayaran')
                            ->options(MetodePembayaran::where('aktif', true)->orderBy('nama_metode')->pluck('nama_metode', 'id'))
                            ->required()
                            ->native(false)
                            ->searchable(),

                        Forms\Components\DatePicker::make('tanggal_bayar')
                            ->label('Tanggal Bayar')
                            ->required()
                            ->default(now())
                            ->native(false)
                            ->maxDate(now()),

                        Forms\Components\Textarea::make('catatan')
                            ->label('Catatan')
                            ->rows(2)
                            ->placeholder('Keterangan tambahan (opsional)')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('pelanggan.nama')
                    ->label('Pelanggan')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('nota_transaksi')
                    ->label('No. Nota Transaksi')
                    ->state(fn ($record) => $record->transaksi?->nota_transaksi)
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->whereHas('transaksi', fn ($t) => $t->where('nota_transaksi', 'like', "%{$search}%"));
                    })
                    ->copyable(fn ($record) => $record->transaksi !== null)
                    ->placeholder('Pembayaran umum')
                    ->description(fn ($record) => $record->transaksi
                        ? $record->transaksi->pembayaranKasbon->count() . 'x pembayaran'
                        : null),

                Tables\Columns\TextColumn::make('tanggal_bayar')
                    ->label('Pembayaran Terakhir')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_dibayar')
                    ->label('Total Dibayar')
                    ->state(fn ($record) => $record->transaksi
                        ? (float) $record->transaksi->pembayaranKasbon->sum('jumlah_bayar')
                        : (float) $record->jumlah_bayar)
                    ->money('IDR')
                    ->weight('bold')
                    ->color('success'),

                Tables\Columns\TextColumn::make('sisa_tagihan')
                    ->label('Sisa Tagihan')
                    ->state(fn ($record) => $record->transaksi
                        ? (float) $record->transaksi->sisa_pembayaran
                        : null)
                    ->money('IDR')
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('metodePembayaran.nama_metode')
                    ->label('Metode')
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('status_nota')
                    ->label('Status')
                    ->badge()
                    ->state(fn ($record) => ($record->transaksi && $record->transaksi->sisa_pembayaran > 0)
                        ? 'belum_lunas'
                        : 'lunas')
                    ->color(fn ($state) => $state === 'lunas' ? 'success' : 'warning')
                    ->formatStateUsing(fn ($state) => $state === 'lunas' ? 'Lunas' : 'Belum Lunas'),

                Tables\Columns\TextColumn::make('catatan')
                    ->label('Catatan')
                    ->limit(30)
                    ->toggleable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Dicatat Oleh')
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->defaultSort('tanggal_bayar', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('pelanggan_id')
                    ->label('Pelanggan')
                    ->relationship('pelanggan', 'nama')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('metode_pembayaran_id')
                    ->label('Metode Pembayaran')
                    ->relationship('metodePembayaran', 'nama_metode'),

                Tables\Filters\SelectFilter::make('status_nota')
                    ->label('Status')
                    ->options([
                        'lunas'       => 'Lunas',
                        'belum_lunas' => 'Belum Lunas',
                    ])
                    ->query(function (Builder $query, array $data) {
                        $value = $data['value'] ?? null;
                        if ($value === 'belum_lunas') {
                            $query->whereIn('transaksi_id', self::transaksiBelumLunasIds());
                        } elseif ($value === 'lunas') {
                            $query->where(fn (Builder $q) => $q
                                ->whereNull('transaksi_id')
                                ->orWhereNotIn('transaksi_id', self::transaksiBelumLunasIds()));
                        }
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
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['dari'], fn ($q, $v) => $q->whereDate('tanggal_bayar', '>=', $v))
                        ->when($data['sampai'], fn ($q, $v) => $q->whereDate('tanggal_bayar', '<=', $v))),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([])
            ->emptyStateIcon('heroicon-o-banknotes')
            ->emptyStateHeading('Belum ada pembayaran kasbon')
            ->emptyStateDescription('Catat pembayaran kasbon dari pelanggan yang masih memiliki piutang.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()->icon('heroicon-o-plus'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPembayaranKasbons::route('/'),
            'create' => Pages\CreatePembayaranKasbon::route('/create'),
            'view'   => Pages\ViewPembayaranKasbon::route('/{record}'),
        ];
    }

    /**
     * Kelompokkan tampilan per nota transaksi: hanya tampilkan pembayaran
     * TERAKHIR untuk tiap transaksi (agar tidak dobel & status selalu terkini).
     * Pembayaran umum (tanpa transaksi) tetap ditampilkan satuan.
     */
    public static function getEloquentQuery(): Builder
    {
        $pembayaranTerakhirPerNota = PembayaranKasbon::query()
            ->selectRaw('MAX(id)')
            ->whereNotNull('transaksi_id')
            ->groupBy('transaksi_id');

        return parent::getEloquentQuery()
            ->with(['pelanggan', 'transaksi.pembayaranKasbon', 'metodePembayaran'])
            ->where(fn (Builder $query) => $query
                ->whereNull('transaksi_id')
                ->orWhereIn('id', $pembayaranTerakhirPerNota));
    }

    /**
     * Subquery id transaksi yang masih punya sisa tagihan (belum lunas).
     * Memakai pola subquery yang sama dengan getEloquentQuery() agar konsisten
     * di seluruh tab & filter (hindari whereHas yang bisa bentrok di PostgreSQL).
     */
    public static function transaksiBelumLunasIds(): Builder
    {
        return Transaksi::query()
            ->where('sisa_pembayaran', '>', 0)
            ->select('id');
    }

    public static function getNavigationBadge(): ?string
    {
        // Hitung transaksi kasbon yang belum lunas (selaras dengan tab "Belum Lunas")
        $count = Transaksi::kasbon()
            ->where(fn ($q) => $q
                ->whereNull('status_transaksi')
                ->orWhere('status_transaksi', '!=', 'batal'))
            ->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Transaksi kasbon yang belum lunas';
    }
}
