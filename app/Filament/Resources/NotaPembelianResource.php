<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NotaPembelianResource\Pages;
use App\Filament\Resources\NotaPembelianResource\RelationManagers;
use App\Models\DetailTransaksi;
use App\Models\NotaPembelian;
use App\Models\Produk;
use App\Models\StokMasuk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;

class NotaPembelianResource extends Resource
{
    protected static ?string $model = NotaPembelian::class;

    protected static ?string $navigationIcon = null;

    protected static ?string $navigationLabel = 'Nota Pembelian';

    protected static ?string $pluralModelLabel = 'Nota Pembelian';

    protected static ?string $label = 'Nota Pembelian';

    protected static ?string $slug = 'nota-pembelian';

    protected static ?string $navigationGroup = 'Mutasi Stok';

    protected static ?int $navigationSort = 4;

    protected static bool $shouldRegisterNavigation = false;

    // ─── Form ─────────────────────────────────────────────────────────────────

    public static function form(Form $form): Form
    {
        return $form->schema([

            // ── Header Nota ───────────────────────────────────────────────────
            Forms\Components\Section::make('Informasi Nota Pembelian')
                ->columns(2)
                ->schema([

                    Forms\Components\Toggle::make('is_auto_generated')
                        ->label('Generate Nomor Otomatis')
                        ->helperText('Aktifkan untuk membuat nomor nota secara otomatis oleh sistem.')
                        ->default(true)
                        ->live()
                        ->afterStateUpdated(function (bool $state, Set $set, string $operation) {
                            // Nomor yang sudah tersimpan (saat edit) tidak diubah oleh toggle ini.
                            if ($operation !== 'create') {
                                return;
                            }
                            $set('no_nota', $state ? null : '');
                        })
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('no_nota')
                        ->label('Nomor Nota')
                        ->required(fn (Get $get, string $operation) => !($operation === 'create' && $get('is_auto_generated')))
                        ->maxLength(100)
                        ->unique(NotaPembelian::class, 'no_nota', ignoreRecord: true)
                        ->validationMessages(['unique' => 'Nomor nota sudah digunakan.'])
                        ->readOnly(fn (Get $get): bool => (bool) $get('is_auto_generated'))
                        // Nomor hasil generate tidak ditampilkan sebagai preview — nomor final
                        // baru dipastikan aman dari race condition saat benar-benar disimpan,
                        // sehingga preview di sini berisiko berbeda dari nomor yang tersimpan.
                        ->placeholder(fn (Get $get, string $operation) => ($operation === 'create' && $get('is_auto_generated'))
                            ? '🤖 Nomor dibuat otomatis oleh sistem.'
                            : null)
                        ->helperText(fn (Get $get, string $operation) => ($operation === 'create' && $get('is_auto_generated'))
                            ? null
                            : '✏️ Input nomor nota sesuai dokumen dari supplier.')
                        ->dehydrated(fn (Get $get, string $operation) => !($operation === 'create' && $get('is_auto_generated')))
                        ->default(null),

                    Forms\Components\DatePicker::make('tanggal_nota')
                        ->label('Tanggal Nota')
                        ->required()
                        ->default(now()->format('Y-m-d')),

                    Forms\Components\Select::make('supplier_id')
                        ->label('Supplier')
                        ->relationship('supplier', 'name')
                        ->searchable()
                        ->preload()
                        ->placeholder('Pilih supplier (opsional)')
                        ->helperText('Kosongkan jika pembelian tidak dari supplier tertentu.'),

                    Forms\Components\Textarea::make('keterangan')
                        ->label('Keterangan Nota')
                        ->maxLength(500)
                        ->rows(2)
                        ->columnSpanFull(),
                ]),

            // ── Daftar Item Produk ────────────────────────────────────────────
            Forms\Components\Section::make('Daftar Produk yang Dibeli')
                ->description('Tambahkan semua produk dalam nota ini. Setiap item akan otomatis membuat transaksi stok masuk tersendiri dengan nomor nota yang sama.')
                ->schema([
                    Forms\Components\Repeater::make('items')
                        ->label(false)
                        ->addActionLabel('+ Tambah Produk')
                        ->minItems(1)
                        ->defaultItems(1)
                        ->reorderable(false)
                        ->collapsible()
                        ->cloneable()
                        ->itemLabel(fn (array $state): string => self::getItemLabel($state))
                        ->schema([

                            // ── Kiri: Form Input Item ──────────────────────
                            Forms\Components\Grid::make(2)->schema([

                                Forms\Components\Group::make()->schema([

                                    Forms\Components\Select::make('produk_id')
                                        ->label('Produk')
                                        ->required()
                                        ->searchable()
                                        ->getSearchResultsUsing(function (string $search) {
                                            $search = strtolower($search);
                                            return Produk::query()
                                                ->with('supplier')
                                                ->where('is_active', true)
                                                ->where(function ($q) use ($search) {
                                                    $q->whereRaw('LOWER(nama_produk) LIKE ?', ["%{$search}%"])
                                                        ->orWhereRaw('LOWER(kode_produk) LIKE ?', ["%{$search}%"])
                                                        ->orWhereRaw('LOWER(barcode) LIKE ?', ["%{$search}%"]);
                                                })
                                                ->limit(50)
                                                ->get()
                                                ->mapWithKeys(fn ($p) => [
                                                    $p->id => implode(' - ', array_filter([
                                                        $p->supplier?->name,
                                                        $p->kode_produk,
                                                        $p->barcode,
                                                        $p->nama_produk,
                                                    ])),
                                                ]);
                                        })
                                        ->getOptionLabelUsing(fn ($value) => optional(
                                            Produk::with('supplier')->find($value)
                                        , fn ($p) => implode(' - ', array_filter([
                                            $p->supplier?->name,
                                            $p->kode_produk,
                                            $p->barcode,
                                            $p->nama_produk,
                                        ]))))
                                        ->live()
                                        ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                            if (!$state) return;
                                            $produk = Produk::with('satuanProduk')->find($state);
                                            if ($produk) {
                                                $set('harga_beli', $produk->harga_beli ?? 0);
                                                $set('satuan_id', $produk->satuan_produk_id);
                                                // Auto-generate keterangan item
                                                self::updateItemKeterangan($set, $get, $produk);
                                            }
                                        }),

                                    Forms\Components\Grid::make(3)->schema([

                                        Forms\Components\TextInput::make('jumlah')
                                            ->label('Jumlah')
                                            ->required()
                                            ->numeric()
                                            ->minValue(1)
                                            ->default(1)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(fn (Set $set, Get $get) =>
                                                self::updateItemKeterangan($set, $get)),

                                        Forms\Components\Select::make('satuan_id')
                                            ->label('Satuan')
                                            ->relationship('satuan', 'nama_satuan')
                                            ->searchable()
                                            ->preload()
                                            ->placeholder('Default'),

                                        Forms\Components\TextInput::make('harga_beli')
                                            ->label('Harga / Item')
                                            ->required()
                                            ->numeric()
                                            ->minValue(0)
                                            ->prefix('Rp')
                                            ->default(0),
                                    ]),

                                    Forms\Components\DatePicker::make('tanggal_masuk')
                                        ->label('Tanggal Masuk Stok')
                                        ->required()
                                        ->default(now()->format('Y-m-d'))
                                        ->helperText('Bisa berbeda dengan tanggal nota.'),

                                    Forms\Components\Textarea::make('keterangan')
                                        ->label('Keterangan Item')
                                        ->maxLength(255)
                                        ->rows(2)
                                        ->helperText('Tergenerate otomatis, bisa diubah.'),

                                ]),

                                // ── Kanan: Panel Analisa ───────────────────
                                Forms\Components\Group::make()->schema([

                                    Forms\Components\Placeholder::make('analisa_produk')
                                        ->label('Analisa Stok & Penjualan')
                                        ->live()
                                        ->content(function (Get $get): HtmlString {
                                            $produkId = $get('produk_id');

                                            if (!$produkId) {
                                                return new HtmlString('
                                                    <div style="
                                                        border: 1.5px dashed #b3dde0;
                                                        border-radius: 10px;
                                                        padding: 24px 16px;
                                                        text-align: center;
                                                        background: #f0fafa;
                                                    ">
                                                        <div style="font-size: 24px; margin-bottom: 8px;">📦</div>
                                                        <div style="font-size: 12px; font-weight: 600; color: #017682; margin-bottom: 4px;">Pilih produk untuk melihat analisa</div>
                                                        <div style="font-size: 11px; color: #5fa8af;">Stok saat ini, saran order, dan histori penjualan akan muncul di sini.</div>
                                                    </div>
                                                ');
                                            }

                                            return self::buildAnalisaHtml($produkId);
                                        }),

                                    Forms\Components\Actions::make([
                                        Forms\Components\Actions\Action::make('lihat_analisa_detail')
                                            ->label('Lihat Detail Analisa')
                                            ->icon('heroicon-o-chart-bar')
                                            ->color('gray')
                                            ->size('sm')
                                            ->modalHeading(fn (Get $get) => 'Analisa Penjualan: ' . (Produk::find($get('produk_id'))?->nama_produk ?? '—'))
                                            ->modalWidth('4xl')
                                            ->modalSubmitAction(false)
                                            ->modalCancelActionLabel('Tutup')
                                            ->visible(fn (Get $get) => filled($get('produk_id')))
                                            ->modalContent(fn (Get $get): HtmlString => self::buildAnalisaDetailHtml($get('produk_id'))),
                                    ]),

                                ]),

                            ]),
                        ]),
                ]),

            // ── Ringkasan ─────────────────────────────────────────────────────
            Forms\Components\Section::make('Ringkasan Pembelian')
                ->columns(2)
                ->schema([
                    Forms\Components\Placeholder::make('total_preview')
                        ->label('Total Nilai Pembelian (estimasi)')
                        ->live()
                        ->content(function (Get $get): string {
                            $items = $get('items') ?? [];
                            $total = collect($items)->sum(fn ($item) =>
                                ((float) ($item['jumlah'] ?? 0)) * ((float) ($item['harga_beli'] ?? 0))
                            );
                            return 'Rp ' . number_format($total, 0, ',', '.');
                        }),

                    Forms\Components\Placeholder::make('jumlah_item')
                        ->label('Jumlah Item Produk')
                        ->live()
                        ->content(fn (Get $get): string => count($get('items') ?? []) . ' produk'),
                ]),

        ]);
    }

    // ─── Table ────────────────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->modifyQueryUsing(fn ($query) => $query->with(['supplier', 'user']))
            ->columns([
                Tables\Columns\TextColumn::make('no_nota')
                    ->label('No. Nota')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'warning' => 'order',
                        'info'    => 'proses',
                        'success' => 'selesai',
                    ])
                    ->formatStateUsing(fn ($state) => \App\Models\NotaPembelian::labelStatus($state ?? 'selesai')),

                Tables\Columns\IconColumn::make('is_flash')
                    ->label('Flash')
                    ->boolean()
                    ->trueIcon('heroicon-o-bolt')
                    ->trueColor('warning')
                    ->falseIcon('heroicon-o-minus')
                    ->falseColor('gray')
                    ->tooltip('Mode Flash: langsung selesai')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('is_auto_generated')
                    ->label('Auto')
                    ->boolean()
                    ->trueIcon('heroicon-o-cpu-chip')
                    ->falseIcon('heroicon-o-pencil-square')
                    ->trueColor('gray')
                    ->falseColor('primary')
                    ->tooltip(fn ($record) => $record->is_auto_generated
                        ? 'Nomor dibuat otomatis oleh sistem'
                        : 'Nomor diinput manual')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('tanggal_nota')
                    ->label('Tanggal Nota')
                    ->date('d M Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('stok_masuks_count')
                    ->label('Jml Item')
                    ->counts('stokMasuks')
                    ->badge()
                    ->color('primary')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('total_nilai')
                    ->label('Total Nilai')
                    ->money('IDR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->limit(40)
                    ->tooltip(fn ($record) => $record->keterangan)
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Dibuat Oleh')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('tanggal_nota', 'desc')
            ->filters([
                Tables\Filters\TrashedFilter::make(),

                Tables\Filters\SelectFilter::make('supplier_id')
                    ->label('Supplier')
                    ->relationship('supplier', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\Filter::make('tanggal')
                    ->form([
                        Forms\Components\DatePicker::make('dari')->label('Dari Tanggal'),
                        Forms\Components\DatePicker::make('sampai')->label('Sampai Tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['dari'],   fn ($q) => $q->whereDate('tanggal_nota', '>=', $data['dari']))
                        ->when($data['sampai'], fn ($q) => $q->whereDate('tanggal_nota', '<=', $data['sampai']))),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->before(function (NotaPembelian $record, Tables\Actions\DeleteAction $action) {
                        if ($record->stokMasuks()->exists()) {
                            Notification::make()
                                ->title('Tidak Bisa Dihapus')
                                ->body('Nota ini masih memiliki data stok masuk terkait. Hapus item stok masuk terlebih dahulu.')
                                ->danger()
                                ->send();
                            $action->cancel();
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
            ]);
    }

    // ─── Pages & Relations ────────────────────────────────────────────────────

    public static function getRelations(): array
    {
        return [
            RelationManagers\StokMasuksRelationManager::class,
            RelationManagers\LogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListNotaPembelians::route('/'),
            'create' => Pages\CreateNotaPembelian::route('/create'),
            'view'   => Pages\ViewNotaPembelian::route('/{record}'),
            'edit'   => Pages\EditNotaPembelian::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->with(['supplier', 'user']);
    }

    // ─── Analisa Helpers (mirror dari StokMasukResource) ─────────────────────

    public static function buildAnalisaHtml(int $produkId): HtmlString
    {
        $produk = Produk::with(['satuanProduk', 'supplier', 'hargaEceranAktif'])->find($produkId);
        if (!$produk) return new HtmlString('');

        $namaSatuan = $produk->satuanProduk?->nama_satuan ?? 'unit';

        $jual30 = DetailTransaksi::where('produk_id', $produkId)
            ->whereHas('transaksi', fn ($q) => $q
                ->where('status_transaksi', '!=', 'batal')
                ->where('tanggal_transaksi', '>=', now()->subDays(30))
            )->sum('qty_real');

        $jual90 = DetailTransaksi::where('produk_id', $produkId)
            ->whereHas('transaksi', fn ($q) => $q
                ->where('status_transaksi', '!=', 'batal')
                ->where('tanggal_transaksi', '>=', now()->subDays(90))
            )->sum('qty_real');

        $rataHarian30 = round($jual30 / 30, 1);
        $rataHarian90 = $jual90 > 0 ? round($jual90 / 90, 1) : 0;
        $rataHarian   = $rataHarian90 ?: $rataHarian30;
        $proyeksi30   = (int) ceil($rataHarian * 30 * 1.1);
        $stokSaatIni  = $produk->stok;

        $perkiraanHabis = $rataHarian > 0 ? round($stokSaatIni / $rataHarian) : null;

        if ($stokSaatIni <= 0) {
            [$stokColor, $stokBg, $stokIcon, $stokLabel] = ['#dc2626', '#fee2e2', '🔴', 'Habis'];
        } elseif ($perkiraanHabis !== null && $perkiraanHabis <= 7) {
            [$stokColor, $stokBg, $stokIcon, $stokLabel] = ['#dc2626', '#fee2e2', '🔴', 'Kritis'];
        } elseif ($perkiraanHabis !== null && $perkiraanHabis <= 14) {
            [$stokColor, $stokBg, $stokIcon, $stokLabel] = ['#d97706', '#fef3c7', '🟡', 'Menipis'];
        } else {
            [$stokColor, $stokBg, $stokIcon, $stokLabel] = ['#017682', '#e6f4f5', '🟢', 'Aman'];
        }

        $perkiraanHabisText = $perkiraanHabis !== null ? "~{$perkiraanHabis} hari" : '—';

        $pct      = $proyeksi30 > 0 ? min(100, round(($stokSaatIni / $proyeksi30) * 100)) : 0;
        $barColor = $pct >= 100 ? '#017682' : ($pct >= 50 ? '#d97706' : '#dc2626');

        if ($jual30 == 0 && $jual90 == 0) {
            [$bannerColor, $bannerBg, $bannerBorder, $bannerIcon] = ['#6b7280', '#f3f4f6', '#d1d5db', '📊'];
            $bannerText = 'Belum ada data penjualan — pertimbangkan order minimal untuk mengisi stok awal.';
        } elseif ($stokSaatIni >= $proyeksi30) {
            [$bannerColor, $bannerBg, $bannerBorder, $bannerIcon] = ['#017682', '#e6f4f5', '#b3dde0', '✅'];
            $bannerText = 'Stok cukup untuk ~30 hari ke depan. Order jika ingin menambah buffer.';
        } else {
            $kurang = max(0, $proyeksi30 - $stokSaatIni);
            [$bannerColor, $bannerBg, $bannerBorder, $bannerIcon] = ['#d97706', '#fffbeb', '#fde68a', '⚠️'];
            $bannerText = "Stok diperkirakan kurang <strong>{$kurang} {$namaSatuan}</strong> untuk 30 hari ke depan — segera order.";
        }

        $hargaBeli = number_format($produk->harga_beli ?? 0, 0, ',', '.');

        return new HtmlString("
            <div style='font-family: system-ui, sans-serif; font-size: 13px;'>
                <div style='background: linear-gradient(135deg, #017682 0%, #015a64 100%); border-radius: 10px 10px 0 0; padding: 12px 16px; display: flex; align-items: center; gap: 10px;'>
                    <div style='flex: 1;'>
                        <div style='color: #a8dde1; font-size: 10px; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 600;'>Supplier</div>
                        <div style='color: #fff; font-weight: 700; font-size: 13px;'>{$produk->supplier?->name}</div>
                    </div>
                    <div style='background: rgba(255,255,255,0.15); border-radius: 6px; padding: 6px 10px; text-align: center;'>
                        <div style='color: #a8dde1; font-size: 10px; text-transform: uppercase; letter-spacing: 0.6px;'>Harga Beli</div>
                        <div style='color: #fff; font-weight: 700; font-size: 13px;'>Rp {$hargaBeli}</div>
                    </div>
                </div>
                <div style='display: grid; grid-template-columns: 1fr 1fr; gap: 1px; background: #e0f2f4; border-left: 1px solid #e0f2f4; border-right: 1px solid #e0f2f4;'>
                    <div style='background: {$stokBg}; padding: 12px 14px;'>
                        <div style='font-size: 10px; color: {$stokColor}; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 2px;'>{$stokIcon} Stok Saat Ini</div>
                        <div style='font-size: 22px; font-weight: 800; color: {$stokColor}; line-height: 1.1;'>{$stokSaatIni}</div>
                        <div style='font-size: 11px; color: {$stokColor}; opacity: 0.8;'>{$namaSatuan} · <strong>{$stokLabel}</strong></div>
                    </div>
                    <div style='background: #fff; padding: 12px 14px;'>
                        <div style='font-size: 10px; color: #6b7280; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 2px;'>⏱ Perkiraan Habis</div>
                        <div style='font-size: 22px; font-weight: 800; color: #374151; line-height: 1.1;'>{$perkiraanHabisText}</div>
                        <div style='font-size: 11px; color: #9ca3af;'>dari sekarang</div>
                    </div>
                    <div style='background: #fff; padding: 12px 14px;'>
                        <div style='font-size: 10px; color: #6b7280; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 2px;'>📈 Terjual 30 Hari</div>
                        <div style='font-size: 22px; font-weight: 800; color: #374151; line-height: 1.1;'>{$jual30}</div>
                        <div style='font-size: 11px; color: #9ca3af;'>{$namaSatuan} &nbsp;·&nbsp; ~{$rataHarian30}/hari</div>
                    </div>
                    <div style='background: #fff; padding: 12px 14px;'>
                        <div style='font-size: 10px; color: #6b7280; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 2px;'>📊 Terjual 90 Hari</div>
                        <div style='font-size: 22px; font-weight: 800; color: #374151; line-height: 1.1;'>{$jual90}</div>
                        <div style='font-size: 11px; color: #9ca3af;'>{$namaSatuan} &nbsp;·&nbsp; ~{$rataHarian90}/hari</div>
                    </div>
                </div>
                <div style='background: #fff; border-left: 1px solid #e0f2f4; border-right: 1px solid #e0f2f4; padding: 12px 14px 10px;'>
                    <div style='display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;'>
                        <span style='font-size: 11px; font-weight: 600; color: #374151;'>Stok vs Kebutuhan 30 Hari</span>
                        <span style='font-size: 11px; font-weight: 700; color: {$barColor};'>{$pct}%</span>
                    </div>
                    <div style='background: #e5e7eb; border-radius: 99px; height: 8px; overflow: hidden;'>
                        <div style='width: {$pct}%; background: {$barColor}; height: 100%; border-radius: 99px; transition: width 0.4s;'></div>
                    </div>
                    <div style='display: flex; justify-content: space-between; margin-top: 4px;'>
                        <span style='font-size: 10px; color: #9ca3af;'>Stok: {$stokSaatIni} {$namaSatuan}</span>
                        <span style='font-size: 10px; color: #9ca3af;'>Butuh: ±{$proyeksi30} {$namaSatuan}</span>
                    </div>
                </div>
                <div style='background: {$bannerBg}; border: 1.5px solid {$bannerBorder}; border-radius: 0 0 10px 10px; padding: 12px 14px;'>
                    <div style='display: flex; align-items: flex-start; gap: 10px;'>
                        <div style='font-size: 20px; line-height: 1; margin-top: 1px;'>{$bannerIcon}</div>
                        <div style='flex: 1;'>
                            <div style='font-size: 10px; font-weight: 700; color: {$bannerColor}; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 3px;'>Saran Order untuk 30 Hari</div>
                            <div style='font-size: 18px; font-weight: 800; color: {$bannerColor}; line-height: 1.1; margin-bottom: 4px;'>±{$proyeksi30} <span style='font-size: 12px; font-weight: 500;'>{$namaSatuan}</span></div>
                            <div style='font-size: 11px; color: {$bannerColor}; opacity: 0.85;'>{$bannerText}</div>
                        </div>
                    </div>
                    <div style='margin-top: 8px; padding-top: 8px; border-top: 1px solid {$bannerBorder};'>
                        <span style='font-size: 10px; color: #9ca3af; font-style: italic;'>*Berdasarkan rata-rata penjualan 90 hari + buffer 10%</span>
                    </div>
                </div>
            </div>
        ");
    }

    public static function buildAnalisaDetailHtml(?int $produkId): HtmlString
    {
        if (!$produkId) return new HtmlString('');

        $produk = Produk::with(['satuanProduk', 'supplier'])->find($produkId);
        if (!$produk) return new HtmlString('');

        $namaSatuan  = $produk->satuanProduk?->nama_satuan ?? 'unit';
        $supplierNama = $produk->supplier?->name ?? '—';
        $stokSaatIni = $produk->stok;

        $periodes = ['7 Hari' => 7, '30 Hari' => 30, '60 Hari' => 60, '90 Hari' => 90];
        $rows = '';
        foreach ($periodes as $label => $days) {
            $qty = DetailTransaksi::where('produk_id', $produkId)
                ->whereHas('transaksi', fn ($q) => $q
                    ->where('status_transaksi', '!=', 'batal')
                    ->where('tanggal_transaksi', '>=', now()->subDays($days))
                )->sum('qty_real');
            $omzet = DetailTransaksi::where('produk_id', $produkId)
                ->whereHas('transaksi', fn ($q) => $q
                    ->where('status_transaksi', '!=', 'batal')
                    ->where('tanggal_transaksi', '>=', now()->subDays($days))
                )->sum('total_akhir');
            $transaksi  = DetailTransaksi::where('produk_id', $produkId)
                ->whereHas('transaksi', fn ($q) => $q
                    ->where('status_transaksi', '!=', 'batal')
                    ->where('tanggal_transaksi', '>=', now()->subDays($days))
                )->count();
            $rataHari   = $days > 0 ? round($qty / $days, 1) : 0;
            $proyeksi30 = (int) ceil($rataHari * 30 * 1.1);
            $rowBg      = $days == 30 ? 'background: #f0fafa;' : '';
            $rows .= "
                <tr style='border-bottom: 1px solid #e5e7eb; {$rowBg}'>
                    <td style='padding: 10px 14px; font-weight: 600; color: #374151;'>{$label}</td>
                    <td style='padding: 10px 14px; text-align: center;'>
                        <span style='font-weight: 700; color: #1d4ed8; font-size: 14px;'>" . number_format($qty) . "</span>
                        <span style='font-size: 11px; color: #9ca3af; display: block;'>{$namaSatuan}</span>
                    </td>
                    <td style='padding: 10px 14px; text-align: center; color: #374151;'>
                        <span style='font-weight: 600;'>{$rataHari}</span>
                        <span style='font-size: 11px; color: #9ca3af;'>/hari</span>
                    </td>
                    <td style='padding: 10px 14px; text-align: center; color: #6b7280;'>" . number_format($transaksi) . "×</td>
                    <td style='padding: 10px 14px; text-align: right; font-weight: 600; color: #059669;'>Rp " . number_format($omzet, 0, ',', '.') . "</td>
                    <td style='padding: 10px 14px; text-align: center;'>
                        <span style='background: #fffbeb; color: #d97706; border: 1px solid #fde68a; border-radius: 6px; padding: 2px 8px; font-weight: 700; font-size: 12px;'>±{$proyeksi30} {$namaSatuan}</span>
                    </td>
                </tr>
            ";
        }

        $restokHistory = StokMasuk::where('produk_id', $produkId)
            ->where('tanggal_masuk', '>=', now()->subDays(90))
            ->orderBy('tanggal_masuk', 'desc')
            ->get();

        $restokRows = '';
        foreach ($restokHistory as $idx => $r) {
            $tgl    = \Carbon\Carbon::parse($r->tanggal_masuk)->format('d M Y');
            $rowBg  = $idx % 2 === 0 ? '#fff' : '#f9fafb';
            $noNota = $r->notaPembelian?->no_nota ?? '—';
            $restokRows .= "
                <tr style='border-bottom: 1px solid #f3f4f6; background: {$rowBg};'>
                    <td style='padding: 8px 14px; font-size: 12px; color: #374151;'>{$tgl}</td>
                    <td style='padding: 8px 14px; font-size: 12px; text-align: center;'>
                        <span style='font-weight: 700; color: #017682;'>{$r->jumlah}</span>
                        <span style='color: #9ca3af;'> {$namaSatuan}</span>
                    </td>
                    <td style='padding: 8px 14px; font-size: 12px; text-align: right; color: #6b7280;'>Rp " . number_format($r->harga_beli ?? 0, 0, ',', '.') . "</td>
                    <td style='padding: 8px 14px; font-size: 12px; color: #017682; font-weight: 600;'>{$noNota}</td>
                    <td style='padding: 8px 14px; font-size: 12px; color: #6b7280;'>" . ($r->keterangan ?? '—') . "</td>
                </tr>
            ";
        }

        if (!$restokRows) {
            $restokRows = '<tr><td colspan="5" style="padding: 20px; text-align: center; color: #9ca3af; font-size: 12px; font-style: italic;">Belum ada histori restok dalam 90 hari terakhir</td></tr>';
        }

        $hargaBeli = number_format($produk->harga_beli ?? 0, 0, ',', '.');

        return new HtmlString("
            <div style='font-family: system-ui, sans-serif; font-size: 13px;'>
                <div style='background: linear-gradient(135deg, #017682 0%, #015a64 100%); border-radius: 10px; padding: 14px 18px; margin-bottom: 16px; display: flex; flex-wrap: wrap; gap: 16px; align-items: center;'>
                    <div>
                        <div style='color: #a8dde1; font-size: 10px; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 600;'>Supplier</div>
                        <div style='color: #fff; font-weight: 700; font-size: 14px;'>{$supplierNama}</div>
                    </div>
                    <div style='width: 1px; background: rgba(255,255,255,0.2); height: 32px;'></div>
                    <div>
                        <div style='color: #a8dde1; font-size: 10px; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 600;'>Stok Saat Ini</div>
                        <div style='color: #fff; font-weight: 700; font-size: 14px;'>{$stokSaatIni} {$namaSatuan}</div>
                    </div>
                    <div style='width: 1px; background: rgba(255,255,255,0.2); height: 32px;'></div>
                    <div>
                        <div style='color: #a8dde1; font-size: 10px; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 600;'>Harga Beli/Unit</div>
                        <div style='color: #fff; font-weight: 700; font-size: 14px;'>Rp {$hargaBeli}</div>
                    </div>
                </div>
                <div style='margin-bottom: 20px;'>
                    <div style='font-size: 13px; font-weight: 700; color: #017682; margin-bottom: 8px; display: flex; align-items: center; gap: 6px;'>📊 Analisa Penjualan per Periode</div>
                    <div style='border-radius: 10px; overflow: hidden; border: 1px solid #e5e7eb;'>
                        <table style='width: 100%; border-collapse: collapse;'>
                            <thead>
                                <tr style='background: linear-gradient(135deg, #017682 0%, #015a64 100%);'>
                                    <th style='padding: 10px 14px; text-align: left; color: #fff; font-size: 12px; font-weight: 600;'>Periode</th>
                                    <th style='padding: 10px 14px; text-align: center; color: #fff; font-size: 12px; font-weight: 600;'>Total Terjual</th>
                                    <th style='padding: 10px 14px; text-align: center; color: #fff; font-size: 12px; font-weight: 600;'>Rata-rata/Hari</th>
                                    <th style='padding: 10px 14px; text-align: center; color: #fff; font-size: 12px; font-weight: 600;'>Transaksi</th>
                                    <th style='padding: 10px 14px; text-align: right; color: #fff; font-size: 12px; font-weight: 600;'>Omzet</th>
                                    <th style='padding: 10px 14px; text-align: center; color: #fff; font-size: 12px; font-weight: 600;'>Saran Order 30hr</th>
                                </tr>
                            </thead>
                            <tbody>{$rows}</tbody>
                        </table>
                    </div>
                    <div style='font-size: 10px; color: #9ca3af; font-style: italic; margin-top: 5px; padding-left: 2px;'>*Saran order = rata-rata/hari × 30 + buffer 10%</div>
                </div>
                <div>
                    <div style='font-size: 13px; font-weight: 700; color: #017682; margin-bottom: 8px; display: flex; align-items: center; gap: 6px;'>📦 Histori Restok 90 Hari Terakhir</div>
                    <div style='border-radius: 10px; overflow: hidden; border: 1px solid #e5e7eb;'>
                        <table style='width: 100%; border-collapse: collapse;'>
                            <thead>
                                <tr style='background: #f0fafa; border-bottom: 2px solid #b3dde0;'>
                                    <th style='padding: 9px 14px; text-align: left; font-size: 11px; color: #017682; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;'>Tanggal</th>
                                    <th style='padding: 9px 14px; text-align: center; font-size: 11px; color: #017682; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;'>Jumlah Masuk</th>
                                    <th style='padding: 9px 14px; text-align: right; font-size: 11px; color: #017682; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;'>Harga/Unit</th>
                                    <th style='padding: 9px 14px; text-align: left; font-size: 11px; color: #017682; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;'>No. Nota</th>
                                    <th style='padding: 9px 14px; text-align: left; font-size: 11px; color: #017682; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;'>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>{$restokRows}</tbody>
                        </table>
                    </div>
                </div>
            </div>
        ");
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    protected static function getItemLabel(array $state): string
    {
        $produk = isset($state['produk_id']) ? Produk::find($state['produk_id']) : null;
        if (!$produk) return 'Item Baru';

        $jumlah   = (float) ($state['jumlah'] ?? 0);
        $harga    = (float) ($state['harga_beli'] ?? 0);
        $subtotal = $jumlah * $harga;

        return $produk->nama_produk
            . ' — ' . number_format($jumlah, 0, ',', '.')
            . ' × Rp ' . number_format($harga, 0, ',', '.')
            . ' = Rp ' . number_format($subtotal, 0, ',', '.');
    }

    protected static function updateItemKeterangan(Set $set, Get $get, ?Produk $produk = null): void
    {
        $produkId = $get('produk_id');
        $jumlah   = $get('jumlah');
        $tanggal  = $get('tanggal_masuk');

        if (!$produkId || !$jumlah) return;

        $produk   = $produk ?? Produk::with('supplier')->find($produkId);
        if (!$produk) return;

        $tgl        = $tanggal ? \Carbon\Carbon::parse($tanggal)->format('d/m/Y') : now()->format('d/m/Y');
        $supplier   = $produk->supplier?->name ?? '';
        $suffix     = $supplier ? " dari supplier {$supplier}" : '';

        $set('keterangan', "Stok masuk {$produk->nama_produk} {$jumlah} item pada {$tgl}{$suffix}");
    }
}
