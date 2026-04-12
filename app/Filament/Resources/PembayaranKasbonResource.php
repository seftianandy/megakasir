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

                Tables\Columns\TextColumn::make('transaksi.nota_transaksi')
                    ->label('No. Nota Transaksi')
                    ->searchable()
                    ->copyable()
                    ->description(fn ($record) => $record->transaksi
                        ? 'Sisa: Rp ' . number_format($record->transaksi->sisa_pembayaran, 0, ',', '.')
                        : null),

                Tables\Columns\TextColumn::make('tanggal_bayar')
                    ->label('Tanggal Bayar')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('jumlah_bayar')
                    ->label('Jumlah Dibayar')
                    ->money('IDR')
                    ->sortable()
                    ->weight('bold')
                    ->color('success')
                    ->summarize([
                        Tables\Columns\Summarizers\Sum::make()
                            ->money('IDR')
                            ->label('Total'),
                    ]),

                Tables\Columns\TextColumn::make('metodePembayaran.nama_metode')
                    ->label('Metode')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'lunas'   => 'success',
                        'sebagian' => 'warning',
                        default   => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'lunas'   => 'Lunas',
                        'sebagian' => 'Sebagian',
                        default   => ucfirst($state),
                    }),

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

                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'lunas'   => 'Lunas',
                        'sebagian' => 'Sebagian',
                    ]),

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

    public static function getNavigationBadge(): ?string
    {
        // Hitung transaksi kasbon yang belum lunas
        $count = Transaksi::kasbon()->count();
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
