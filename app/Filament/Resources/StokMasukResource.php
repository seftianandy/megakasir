<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StokMasukResource\Pages;
use App\Filament\Resources\StokMasukResource\RelationManagers;
use App\Filament\Clusters\Stok;
use App\Models\StokMasuk;
use App\Models\Produk;
use App\Models\DetailTransaksi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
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
use Illuminate\Support\HtmlString;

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
                Forms\Components\Grid::make(2)
                    ->schema([

                        // ─── KOLOM KIRI: Form Input ───────────────────────
                        Forms\Components\Group::make()
                            ->schema([
                                Forms\Components\Select::make('produk_id')
                                    ->label('Produk')
                                    ->relationship('produk', 'nama_produk')
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->reactive()
                                    ->getSearchResultsUsing(function (string $search) {
                                        $search = strtolower($search);
                                        return Produk::query()
                                            ->with('supplier')
                                            ->where(function ($query) use ($search) {
                                                $query->whereRaw('LOWER(nama_produk) LIKE ?', ["%{$search}%"])
                                                    ->orWhereRaw('LOWER(kode_produk) LIKE ?', ["%{$search}%"])
                                                    ->orWhereRaw('LOWER(barcode) LIKE ?', ["%{$search}%"]);
                                            })
                                            ->limit(50)
                                            ->get()
                                            ->mapWithKeys(fn ($item) => [
                                                $item->id => implode(' - ', array_filter([
                                                    $item->supplier?->name,
                                                    $item->kode_produk,
                                                    $item->barcode,
                                                    $item->nama_produk,
                                                ]))
                                            ]);
                                    })
                                    ->getOptionLabelsUsing(function (array $values) {
                                        return Produk::with('supplier')->whereIn('id', $values)
                                            ->get()
                                            ->mapWithKeys(fn ($item) => [
                                                $item->id => implode(' - ', array_filter([
                                                    $item->supplier?->name,
                                                    $item->kode_produk,
                                                    $item->barcode,
                                                    $item->nama_produk,
                                                ]))
                                            ]);
                                    })
                                    ->getOptionLabelFromRecordUsing(function (Produk $record) {
                                        return implode(' - ', array_filter([
                                            $record->supplier?->name,
                                            $record->kode_produk,
                                            $record->barcode,
                                            $record->nama_produk,
                                        ]));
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

                                Forms\Components\Textarea::make('keterangan')
                                    ->maxLength(255)
                                    ->helperText('Keterangan otomatis tergenerate dan bisa diubah sesuai kebutuhan.'),
                            ]),

                        // ─── KOLOM KANAN: Panel Analisa ──────────────────
                        Forms\Components\Group::make()
                            ->schema([
                                Forms\Components\Placeholder::make('analisa_produk')
                                    ->label('Analisa Stok & Penjualan')
                                    ->content(function (Get $get): HtmlString {
                                        $produkId = $get('produk_id');

                                        // ── State kosong ──────────────────────────────
                                        if (!$produkId) {
                                            return new HtmlString('
                                                <div style="
                                                    border: 1.5px dashed #b3dde0;
                                                    border-radius: 10px;
                                                    padding: 28px 20px;
                                                    text-align: center;
                                                    background: #f0fafa;
                                                ">
                                                    <div style="font-size: 28px; margin-bottom: 8px;">📦</div>
                                                    <div style="font-size: 13px; font-weight: 600; color: #017682; margin-bottom: 4px;">Pilih produk terlebih dahulu</div>
                                                    <div style="font-size: 12px; color: #5fa8af;">Analisa stok dan saran order akan muncul di sini setelah produk dipilih.</div>
                                                </div>
                                            ');
                                        }

                                        $produk = Produk::with(['satuanProduk', 'supplier', 'hargaEceranAktif'])->find($produkId);
                                        if (!$produk) return new HtmlString('');

                                        $namaSatuan = $produk->satuanProduk?->nama_satuan ?? 'unit';

                                        // ── Data penjualan ────────────────────────────
                                        $jual30 = DetailTransaksi::where('produk_id', $produkId)
                                            ->whereHas('transaksi', fn($q) => $q
                                                ->where('status_transaksi', '!=', 'batal')
                                                ->where('tanggal_transaksi', '>=', now()->subDays(30))
                                            )->sum('qty_real');

                                        $jual90 = DetailTransaksi::where('produk_id', $produkId)
                                            ->whereHas('transaksi', fn($q) => $q
                                                ->where('status_transaksi', '!=', 'batal')
                                                ->where('tanggal_transaksi', '>=', now()->subDays(90))
                                            )->sum('qty_real');

                                        $rataHarian30 = round($jual30 / 30, 1);
                                        $rataHarian90 = $jual90 > 0 ? round($jual90 / 90, 1) : 0;
                                        $rataHarian   = $rataHarian90 ?: $rataHarian30;

                                        $proyeksi30   = (int) ceil($rataHarian * 30 * 1.1);
                                        $stokSaatIni  = $produk->stok;

                                        $perkiraanHabis = $rataHarian > 0
                                            ? round($stokSaatIni / $rataHarian)
                                            : null;

                                        // ── Status stok ───────────────────────────────
                                        if ($stokSaatIni <= 0) {
                                            $stokColor  = '#dc2626'; $stokBg = '#fee2e2';
                                            $stokIcon   = '🔴'; $stokLabel = 'Habis';
                                        } elseif ($perkiraanHabis !== null && $perkiraanHabis <= 7) {
                                            $stokColor  = '#dc2626'; $stokBg = '#fee2e2';
                                            $stokIcon   = '🔴'; $stokLabel = 'Kritis';
                                        } elseif ($perkiraanHabis !== null && $perkiraanHabis <= 14) {
                                            $stokColor  = '#d97706'; $stokBg = '#fef3c7';
                                            $stokIcon   = '🟡'; $stokLabel = 'Menipis';
                                        } else {
                                            $stokColor  = '#017682'; $stokBg = '#e6f4f5';
                                            $stokIcon   = '🟢'; $stokLabel = 'Aman';
                                        }

                                        $perkiraanHabisText = $perkiraanHabis !== null ? "~{$perkiraanHabis} hari" : '—';

                                        // ── Progress bar stok vs proyeksi ─────────────
                                        $pct = $proyeksi30 > 0
                                            ? min(100, round(($stokSaatIni / $proyeksi30) * 100))
                                            : 0;
                                        $barColor = $pct >= 100 ? '#017682' : ($pct >= 50 ? '#d97706' : '#dc2626');

                                        // ── Banner saran order ────────────────────────
                                        if ($jual30 == 0 && $jual90 == 0) {
                                            $bannerColor = '#6b7280'; $bannerBg = '#f3f4f6'; $bannerBorder = '#d1d5db';
                                            $bannerIcon  = '📊';
                                            $bannerText  = 'Belum ada data penjualan — pertimbangkan order minimal untuk mengisi stok awal.';
                                        } elseif ($stokSaatIni >= $proyeksi30) {
                                            $bannerColor = '#017682'; $bannerBg = '#e6f4f5'; $bannerBorder = '#b3dde0';
                                            $bannerIcon  = '✅';
                                            $bannerText  = "Stok cukup untuk ~30 hari ke depan. Order jika ingin menambah buffer.";
                                        } else {
                                            $kurang = max(0, $proyeksi30 - $stokSaatIni);
                                            $bannerColor = '#d97706'; $bannerBg = '#fffbeb'; $bannerBorder = '#fde68a';
                                            $bannerIcon  = '⚠️';
                                            $bannerText  = "Stok diperkirakan kurang <strong>{$kurang} {$namaSatuan}</strong> untuk 30 hari ke depan — segera order.";
                                        }

                                        return new HtmlString("
                                            <div style='font-family: system-ui, sans-serif; font-size: 13px;'>

                                                <!-- ── Header info produk ── -->
                                                <div style='
                                                    background: linear-gradient(135deg, #017682 0%, #015a64 100%);
                                                    border-radius: 10px 10px 0 0;
                                                    padding: 12px 16px;
                                                    display: flex;
                                                    align-items: center;
                                                    gap: 10px;
                                                    margin-bottom: 0;
                                                '>
                                                    <div style='flex: 1;'>
                                                        <div style='color: #a8dde1; font-size: 10px; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 600;'>Supplier</div>
                                                        <div style='color: #fff; font-weight: 700; font-size: 13px;'>{$produk->supplier?->name}</div>
                                                    </div>
                                                    <div style='
                                                        background: rgba(255,255,255,0.15);
                                                        border-radius: 6px;
                                                        padding: 6px 10px;
                                                        text-align: center;
                                                    '>
                                                        <div style='color: #a8dde1; font-size: 10px; text-transform: uppercase; letter-spacing: 0.6px;'>Harga Beli</div>
                                                        <div style='color: #fff; font-weight: 700; font-size: 13px;'>Rp " . number_format($produk->harga_beli ?? 0, 0, ',', '.') . "</div>
                                                    </div>
                                                </div>

                                                <!-- ── 4 kartu metrik ── -->
                                                <div style='
                                                    display: grid;
                                                    grid-template-columns: 1fr 1fr;
                                                    gap: 1px;
                                                    background: #e0f2f4;
                                                    border-left: 1px solid #e0f2f4;
                                                    border-right: 1px solid #e0f2f4;
                                                '>
                                                    <!-- Stok Saat Ini -->
                                                    <div style='background: {$stokBg}; padding: 12px 14px;'>
                                                        <div style='font-size: 10px; color: {$stokColor}; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 2px;'>{$stokIcon} Stok Saat Ini</div>
                                                        <div style='font-size: 22px; font-weight: 800; color: {$stokColor}; line-height: 1.1;'>{$stokSaatIni}</div>
                                                        <div style='font-size: 11px; color: {$stokColor}; opacity: 0.8;'>{$namaSatuan} · <strong>{$stokLabel}</strong></div>
                                                    </div>

                                                    <!-- Est. Habis -->
                                                    <div style='background: #fff; padding: 12px 14px;'>
                                                        <div style='font-size: 10px; color: #6b7280; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 2px;'>⏱ Perkiraan Habis</div>
                                                        <div style='font-size: 22px; font-weight: 800; color: #374151; line-height: 1.1;'>{$perkiraanHabisText}</div>
                                                        <div style='font-size: 11px; color: #9ca3af;'>dari sekarang</div>
                                                    </div>

                                                    <!-- Terjual 30 hari -->
                                                    <div style='background: #fff; padding: 12px 14px;'>
                                                        <div style='font-size: 10px; color: #6b7280; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 2px;'>📈 Terjual 30 Hari</div>
                                                        <div style='font-size: 22px; font-weight: 800; color: #374151; line-height: 1.1;'>{$jual30}</div>
                                                        <div style='font-size: 11px; color: #9ca3af;'>{$namaSatuan} &nbsp;·&nbsp; ~{$rataHarian30}/hari</div>
                                                    </div>

                                                    <!-- Terjual 90 hari -->
                                                    <div style='background: #fff; padding: 12px 14px;'>
                                                        <div style='font-size: 10px; color: #6b7280; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 2px;'>📊 Terjual 90 Hari</div>
                                                        <div style='font-size: 22px; font-weight: 800; color: #374151; line-height: 1.1;'>{$jual90}</div>
                                                        <div style='font-size: 11px; color: #9ca3af;'>{$namaSatuan} &nbsp;·&nbsp; ~{$rataHarian90}/hari</div>
                                                    </div>
                                                </div>

                                                <!-- ── Progress stok vs kebutuhan ── -->
                                                <div style='
                                                    background: #fff;
                                                    border-left: 1px solid #e0f2f4;
                                                    border-right: 1px solid #e0f2f4;
                                                    padding: 12px 14px 10px;
                                                '>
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

                                                <!-- ── Banner saran order ── -->
                                                <div style='
                                                    background: {$bannerBg};
                                                    border: 1.5px solid {$bannerBorder};
                                                    border-radius: 0 0 10px 10px;
                                                    padding: 12px 14px;
                                                '>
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
                                    }),

                                // Tombol detail analisa
                                Forms\Components\Actions::make([
                                    Forms\Components\Actions\Action::make('lihat_analisa_detail')
                                        ->label('Lihat Detail Analisa Penjualan')
                                        ->icon('heroicon-o-chart-bar')
                                        ->color('gray')
                                        ->size('sm')
                                        ->modalHeading(fn (Get $get) => 'Analisa Penjualan: ' . (Produk::find($get('produk_id'))?->nama_produk ?? '—'))
                                        ->modalWidth('4xl')
                                        ->modalSubmitAction(false)
                                        ->modalCancelActionLabel('Tutup')
                                        ->visible(fn (Get $get) => filled($get('produk_id')))
                                        ->modalContent(function (Get $get): HtmlString {
                                            $produkId = $get('produk_id');
                                            if (!$produkId) return new HtmlString('');

                                            $produk = Produk::with(['satuanProduk', 'supplier'])->find($produkId);
                                            if (!$produk) return new HtmlString('');

                                            $namaSatuan = $produk->satuanProduk?->nama_satuan ?? 'unit';

                                            // ── Tabel analisa per periode ─────────────
                                            $periodes = [
                                                '7 Hari'  => 7,
                                                '30 Hari' => 30,
                                                '60 Hari' => 60,
                                                '90 Hari' => 90,
                                            ];

                                            $rows = '';
                                            foreach ($periodes as $label => $days) {
                                                $qty = DetailTransaksi::where('produk_id', $produkId)
                                                    ->whereHas('transaksi', fn($q) => $q
                                                        ->where('status_transaksi', '!=', 'batal')
                                                        ->where('tanggal_transaksi', '>=', now()->subDays($days))
                                                    )->sum('qty_real');

                                                $omzet = DetailTransaksi::where('produk_id', $produkId)
                                                    ->whereHas('transaksi', fn($q) => $q
                                                        ->where('status_transaksi', '!=', 'batal')
                                                        ->where('tanggal_transaksi', '>=', now()->subDays($days))
                                                    )->sum('total_akhir');

                                                $transaksi = DetailTransaksi::where('produk_id', $produkId)
                                                    ->whereHas('transaksi', fn($q) => $q
                                                        ->where('status_transaksi', '!=', 'batal')
                                                        ->where('tanggal_transaksi', '>=', now()->subDays($days))
                                                    )->count();

                                                $rataHari   = $days > 0 ? round($qty / $days, 1) : 0;
                                                $proyeksi30 = (int) ceil($rataHari * 30 * 1.1);

                                                $rowBg = $days == 30 ? "background: #f0fafa;" : "";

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
                                                            <span style='
                                                                background: #fffbeb; color: #d97706;
                                                                border: 1px solid #fde68a;
                                                                border-radius: 6px; padding: 2px 8px;
                                                                font-weight: 700; font-size: 12px;
                                                            '>±{$proyeksi30} {$namaSatuan}</span>
                                                        </td>
                                                    </tr>
                                                ";
                                            }

                                            // ── Histori restok ────────────────────────
                                            $restokHistory = StokMasuk::where('produk_id', $produkId)
                                                ->where('tanggal_masuk', '>=', now()->subDays(90))
                                                ->orderBy('tanggal_masuk', 'desc')
                                                ->get();

                                            $restokRows = '';
                                            foreach ($restokHistory as $idx => $r) {
                                                $tgl    = \Carbon\Carbon::parse($r->tanggal_masuk)->format('d M Y');
                                                $rowBg  = $idx % 2 === 0 ? '#fff' : '#f9fafb';
                                                $restokRows .= "
                                                    <tr style='border-bottom: 1px solid #f3f4f6; background: {$rowBg};'>
                                                        <td style='padding: 8px 14px; font-size: 12px; color: #374151;'>{$tgl}</td>
                                                        <td style='padding: 8px 14px; font-size: 12px; text-align: center;'>
                                                            <span style='font-weight: 700; color: #017682;'>{$r->jumlah}</span>
                                                            <span style='color: #9ca3af;'> {$namaSatuan}</span>
                                                        </td>
                                                        <td style='padding: 8px 14px; font-size: 12px; text-align: right; color: #6b7280;'>
                                                            Rp " . number_format($r->harga_beli ?? 0, 0, ',', '.') . "
                                                        </td>
                                                        <td style='padding: 8px 14px; font-size: 12px; color: #6b7280;'>" . ($r->keterangan ?? '—') . "</td>
                                                    </tr>
                                                ";
                                            }

                                            if (!$restokRows) {
                                                $restokRows = '
                                                    <tr>
                                                        <td colspan="4" style="padding: 20px; text-align: center; color: #9ca3af; font-size: 12px; font-style: italic;">
                                                            Belum ada histori restok dalam 90 hari terakhir
                                                        </td>
                                                    </tr>
                                                ';
                                            }

                                            $supplierNama = $produk->supplier?->name ?? '—';
                                            $stokSaatIni  = $produk->stok;

                                            return new HtmlString("
                                                <div style='font-family: system-ui, sans-serif; font-size: 13px;'>

                                                    <!-- Header info produk -->
                                                    <div style='
                                                        background: linear-gradient(135deg, #017682 0%, #015a64 100%);
                                                        border-radius: 10px;
                                                        padding: 14px 18px;
                                                        margin-bottom: 16px;
                                                        display: flex;
                                                        flex-wrap: wrap;
                                                        gap: 16px;
                                                        align-items: center;
                                                    '>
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
                                                            <div style='color: #fff; font-weight: 700; font-size: 14px;'>Rp " . number_format($produk->harga_beli, 0, ',', '.') . "</div>
                                                        </div>
                                                    </div>

                                                    <!-- Tabel analisa per periode -->
                                                    <div style='margin-bottom: 20px;'>
                                                        <div style='font-size: 13px; font-weight: 700; color: #017682; margin-bottom: 8px; display: flex; align-items: center; gap: 6px;'>
                                                            <span>📊</span> Analisa Penjualan per Periode
                                                        </div>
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
                                                        <div style='font-size: 10px; color: #9ca3af; font-style: italic; margin-top: 5px; padding-left: 2px;'>
                                                            *Saran order = rata-rata/hari × 30 + buffer 10%
                                                        </div>
                                                    </div>

                                                    <!-- Histori restok -->
                                                    <div>
                                                        <div style='font-size: 13px; font-weight: 700; color: #017682; margin-bottom: 8px; display: flex; align-items: center; gap: 6px;'>
                                                            <span>📦</span> Histori Restok 90 Hari Terakhir
                                                        </div>
                                                        <div style='border-radius: 10px; overflow: hidden; border: 1px solid #e5e7eb;'>
                                                            <table style='width: 100%; border-collapse: collapse;'>
                                                                <thead>
                                                                    <tr style='background: #f0fafa; border-bottom: 2px solid #b3dde0;'>
                                                                        <th style='padding: 9px 14px; text-align: left; font-size: 11px; color: #017682; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;'>Tanggal</th>
                                                                        <th style='padding: 9px 14px; text-align: center; font-size: 11px; color: #017682; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;'>Jumlah Masuk</th>
                                                                        <th style='padding: 9px 14px; text-align: right; font-size: 11px; color: #017682; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;'>Harga Beli/Unit</th>
                                                                        <th style='padding: 9px 14px; text-align: left; font-size: 11px; color: #017682; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;'>Keterangan</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>{$restokRows}</tbody>
                                                            </table>
                                                        </div>
                                                    </div>

                                                </div>
                                            ");
                                        }),
                                ]),
                            ]),
                    ]),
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
                'produk.supplier',
                'satuan',
                'user',
                'notaPembelian.supplier',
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

                Tables\Columns\TextColumn::make('notaPembelian.no_nota')
                    ->label('No. Nota')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-')
                    ->badge()
                    ->color('gray')
                    ->url(fn ($record) => $record->nota_pembelian_id
                        ? \App\Filament\Resources\NotaPembelianResource::getUrl('view', ['record' => $record->nota_pembelian_id])
                        : null)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('notaPembelian.supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable()
                    ->placeholder(fn ($record) => $record->produk?->supplier?->name ?? '-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('produk.kategoriProduk.nama_kategori')
                    ->label('Kategori')
                    ->badge()
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->color('info'),

                Tables\Columns\TextColumn::make('jumlah')
                    ->label('Jumlah Masuk')
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(function (StokMasuk $record): string {
                        $produk = $record->produk;
                        if (!$produk) return number_format($record->jumlah, 0, ',', '.');
                        $satuan = $record->satuan->nama_satuan ?? $produk->satuanProduk->nama_satuan ?? 'unit';
                        return number_format($record->jumlah, 0, ',', '.') . ' ' . $satuan;
                    })
                    ->description(function (StokMasuk $record): ?string {
                        $produk = $record->produk;
                        if (!$produk || !$produk->has_harga_eceran) return null;
                        if ($record->jumlah_terkecil && $record->jumlah_terkecil > 0) {
                            $hargaEceran = $produk->hargaEceran()->where('is_active', true)->first();
                            if ($hargaEceran) {
                                $satuanEceran = $hargaEceran->satuanEceran->nama_satuan ?? 'pcs';
                                return "= " . number_format($record->jumlah_terkecil, 0, ',', '.') . " {$satuanEceran}";
                            }
                        }
                        return null;
                    }),

                Tables\Columns\TextColumn::make('sisa_jumlah')
                    ->label('Sisa Stok')
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(function (StokMasuk $record): string {
                        $produk = $record->produk;
                        if (!$produk) return number_format($record->sisa_jumlah ?? 0, 0, ',', '.');
                        if (!$produk->has_harga_eceran) {
                            $satuan = $record->satuan->nama_satuan ?? $produk->satuanProduk->nama_satuan ?? 'unit';
                            return number_format($record->sisa_jumlah ?? 0, 0, ',', '.') . ' ' . $satuan;
                        }
                        $hargaEceran = $produk->hargaEceran()->where('is_active', true)->first();
                        if (!$hargaEceran || !$record->sisa_terkecil) return '0';
                        $satuanPaket  = $hargaEceran->satuanPaket->nama_satuan ?? 'Pack';
                        $satuanEceran = $hargaEceran->satuanEceran->nama_satuan ?? 'Pcs';
                        $jumlahPerPaket = $hargaEceran->jumlah_per_paket ?? 1;
                        $sisaTerkecil = $record->sisa_terkecil;
                        $jumlahPaket  = floor($sisaTerkecil / $jumlahPerPaket);
                        $sisaEceran   = $sisaTerkecil % $jumlahPerPaket;
                        if ($jumlahPaket > 0 && $sisaEceran > 0) return "{$jumlahPaket} {$satuanPaket} + {$sisaEceran} {$satuanEceran}";
                        if ($jumlahPaket > 0) return "{$jumlahPaket} {$satuanPaket}";
                        return "{$sisaEceran} {$satuanEceran}";
                    })
                    ->description(function (StokMasuk $record): ?string {
                        $produk = $record->produk;
                        if (!$produk || !$produk->has_harga_eceran) return null;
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
                        $sisa  = $record->sisa_terkecil ?? $record->sisa_jumlah ?? 0;
                        $total = $record->jumlah_terkecil ?? $record->jumlah ?? 1;
                        if ($sisa <= 0) return 'danger';
                        if ($sisa <= $total * 0.3) return 'warning';
                        return 'success';
                    }),

                Tables\Columns\TextColumn::make('persentase_sisa')
                    ->label('% Tersisa')
                    ->alignCenter()
                    ->toggleable()
                    ->state(function (StokMasuk $record): string {
                        $sisa  = $record->sisa_terkecil ?? $record->sisa_jumlah ?? 0;
                        $total = $record->jumlah_terkecil ?? $record->jumlah ?? 1;
                        $pct   = ($total > 0) ? ($sisa / $total) * 100 : 0;
                        return number_format($pct, 1) . '%';
                    })
                    ->badge()
                    ->color(function (StokMasuk $record): string {
                        $sisa  = $record->sisa_terkecil ?? $record->sisa_jumlah ?? 0;
                        $total = $record->jumlah_terkecil ?? $record->jumlah ?? 1;
                        $pct   = ($total > 0) ? ($sisa / $total) * 100 : 0;
                        if ($pct <= 0)  return 'danger';
                        if ($pct <= 30) return 'warning';
                        if ($pct <= 70) return 'info';
                        return 'success';
                    }),

                Tables\Columns\TextColumn::make('harga_beli')
                    ->label('Harga @item')
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('total_nilai')
                    ->label('Total Nilai')
                    ->state(fn (StokMasuk $record): float => ($record->harga_beli ?? 0) * ($record->jumlah ?? 0))
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('tanggal_masuk')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(),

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

                SelectFilter::make('status_sisa')
                    ->label('Status Sisa Stok')
                    ->options([
                        'habis'  => 'Habis (0%)',
                        'kritis' => 'Kritis (< 30%)',
                        'sedang' => 'Sedang (30-70%)',
                        'banyak' => 'Banyak (> 70%)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (!isset($data['value'])) return $query;
                        return $query->where(function ($q) use ($data) {
                            $q->whereHas('produk', function ($produkQuery) use ($data) {
                                $produkQuery->where('has_harga_eceran', true);
                                return match ($data['value']) {
                                    'habis'  => $produkQuery->where('sisa_terkecil', '<=', 0),
                                    'kritis' => $produkQuery->whereRaw('sisa_terkecil > 0 AND sisa_terkecil <= (jumlah_terkecil * 0.3)'),
                                    'sedang' => $produkQuery->whereRaw('sisa_terkecil > (jumlah_terkecil * 0.3) AND sisa_terkecil <= (jumlah_terkecil * 0.7)'),
                                    'banyak' => $produkQuery->whereRaw('sisa_terkecil > (jumlah_terkecil * 0.7)'),
                                    default  => $produkQuery,
                                };
                            })->orWhereHas('produk', function ($produkQuery) use ($data) {
                                $produkQuery->where('has_harga_eceran', false);
                                return match ($data['value']) {
                                    'habis'  => $produkQuery->where('sisa_jumlah', '<=', 0),
                                    'kritis' => $produkQuery->whereRaw('sisa_jumlah > 0 AND sisa_jumlah <= (jumlah * 0.3)'),
                                    'sedang' => $produkQuery->whereRaw('sisa_jumlah > (jumlah * 0.3) AND sisa_jumlah <= (jumlah * 0.7)'),
                                    'banyak' => $produkQuery->whereRaw('sisa_jumlah > (jumlah * 0.7)'),
                                    default  => $produkQuery,
                                };
                            });
                        });
                    })
                    ->indicator('Status Sisa'),

                SelectFilter::make('kategori')
                    ->label('Kategori Produk')
                    ->relationship('produk.kategoriProduk', 'nama_kategori')
                    ->searchable()
                    ->preload()
                    ->indicator('Kategori'),

                Filter::make('supplier')
                    ->form([
                        Forms\Components\Select::make('supplier_id')
                            ->label('Supplier')
                            ->placeholder('Semua')
                            ->options(fn () => \App\Models\Supplier::pluck('name', 'id')->map(function ($name) {
                                return mb_strlen($name) > 30 ? mb_substr($name, 0, 27) . '...' : $name;
                            }))
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(fn (callable $set) => $set('nota_pembelian.nota_pembelian_id', null)),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['supplier_id'],
                        fn (Builder $query, $supplierId) => $query->where(function (Builder $q) use ($supplierId) {
                            $q->whereHas('notaPembelian', fn (Builder $sub) => $sub->where('supplier_id', $supplierId))
                                ->orWhereHas('produk', fn (Builder $sub) => $sub->where('supplier_id', $supplierId));
                        })
                    ))
                    ->indicateUsing(function (array $data): ?string {
                        if (!$data['supplier_id']) return null;
                        $supplierName = \App\Models\Supplier::find($data['supplier_id'])?->name;
                        return $supplierName ? 'Supplier: ' . $supplierName : null;
                    }),

                Filter::make('dari_tanggal')
                    ->form([
                        Forms\Components\DatePicker::make('dari_tanggal')
                            ->label('Dari Tanggal')
                            ->live(),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['dari_tanggal'],
                        fn (Builder $query, $date): Builder => $query->whereDate('tanggal_masuk', '>=', $date),
                    ))
                    ->indicateUsing(fn (array $data): ?string =>
                        $data['dari_tanggal'] ?? null
                            ? 'Dari: ' . \Carbon\Carbon::parse($data['dari_tanggal'])->format('d M Y')
                            : null
                    ),

                Filter::make('sampai_tanggal')
                    ->form([
                        Forms\Components\DatePicker::make('sampai_tanggal')
                            ->label('Sampai Tanggal')
                            ->live(),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['sampai_tanggal'],
                        fn (Builder $query, $date): Builder => $query->whereDate('tanggal_masuk', '<=', $date),
                    ))
                    ->indicateUsing(fn (array $data): ?string =>
                        $data['sampai_tanggal'] ?? null
                            ? 'Sampai: ' . \Carbon\Carbon::parse($data['sampai_tanggal'])->format('d M Y')
                            : null
                    ),

                TernaryFilter::make('has_harga_eceran')
                    ->label('Penjualan Eceran')
                    ->placeholder('Semua Produk')
                    ->trueLabel('Produk Eceran')
                    ->falseLabel('Produk Reguler')
                    ->queries(
                        true:  fn (Builder $query) => $query->whereHas('produk', fn ($q) => $q->where('has_harga_eceran', true)),
                        false: fn (Builder $query) => $query->whereHas('produk', fn ($q) => $q->where('has_harga_eceran', false)),
                    )
                    ->indicator('Tipe Penjualan'),

                Filter::make('nota_pembelian')
                    ->form([
                        Forms\Components\Select::make('nota_pembelian_id')
                            ->label('Nota Pembelian')
                            ->placeholder('Semua Nota')
                            ->options(function (Get $get) {
                                $supplierId = $get('../supplier.supplier_id');
                                $dariTanggal = $get('../dari_tanggal.dari_tanggal');
                                $sampaiTanggal = $get('../sampai_tanggal.sampai_tanggal');

                                $query = \App\Models\NotaPembelian::query()
                                    ->whereHas('stokMasuks')
                                    ->with('supplier');

                                if ($supplierId) {
                                    $query->where('supplier_id', $supplierId);
                                }

                                if ($dariTanggal && $sampaiTanggal) {
                                    $query->whereBetween('tanggal_nota', [$dariTanggal, $sampaiTanggal]);
                                } elseif ($dariTanggal) {
                                    $query->whereBetween('tanggal_nota', [$dariTanggal, now()->format('Y-m-d')]);
                                } elseif ($sampaiTanggal) {
                                    $query->whereDate('tanggal_nota', '<=', $sampaiTanggal);
                                }

                                return $query->get()->mapWithKeys(function ($nota) {
                                    $supplierName = $nota->supplier?->name ?? 'Tanpa Supplier';
                                    if (mb_strlen($supplierName) > 25) {
                                        $supplierName = mb_substr($supplierName, 0, 22) . '...';
                                    }
                                    return [$nota->id => "{$nota->no_nota} - {$supplierName}"];
                                });
                            })
                            ->searchable()
                            ->preload(),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['nota_pembelian_id'],
                        fn (Builder $query, $notaId) => $query->where('nota_pembelian_id', $notaId)
                    ))
                    ->indicateUsing(function (array $data): ?string {
                        if (!$data['nota_pembelian_id']) return null;
                        $notaNo = \App\Models\NotaPembelian::find($data['nota_pembelian_id'])?->no_nota;
                        return $notaNo ? 'Nota: ' . $notaNo : null;
                    }),
            ])
            ->filtersLayout(Tables\Enums\FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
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
                            $successCount = $failedCount = $skippedCount = 0;
                            foreach ($records as $stokMasuk) {
                                try {
                                    if (!is_null($stokMasuk->sisa_jumlah)) { $skippedCount++; continue; }
                                    $produk = Produk::find($stokMasuk->produk_id);
                                    if (!$produk) { $failedCount++; continue; }
                                    $stokMasuk->sisa_jumlah = $stokMasuk->jumlah;
                                    $stokMasuk->harga_beli  = $produk->harga_beli;
                                    $formattedDate = \Carbon\Carbon::parse($stokMasuk->tanggal_masuk)->format('d/m/Y');
                                    $stokMasuk->keterangan  = "Stok masuk {$produk->nama_produk} {$stokMasuk->jumlah} item pada {$formattedDate}";
                                    $stokMasuk->save();
                                    $successCount++;
                                } catch (\Exception $e) {
                                    $failedCount++;
                                }
                            }
                            if ($successCount > 0) Notification::make()->title('Berhasil Update Data')->body("{$successCount} data berhasil diupdate.")->success()->send();
                            if ($skippedCount > 0) Notification::make()->title('Data Dilewati')->body("{$skippedCount} data dilewati karena sisa jumlah sudah terisi.")->info()->send();
                            if ($failedCount > 0)  Notification::make()->title('Sebagian Data Gagal')->body("{$failedCount} data gagal diupdate.")->warning()->send();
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
            ->with(['produk' => fn ($query) => $query->withTrashed()])
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->latest();
    }

    public static function getRelations(): array
    {
        return [];
    }

    protected static function updateKeterangan(callable $set, callable $get): void
    {
        $produkId = $get('produk_id');
        $jumlah   = $get('jumlah');
        $tanggal  = $get('tanggal_masuk');

        if (!$produkId || !$jumlah || !$tanggal) return;

        $produk = Produk::with('supplier')->find($produkId);
        if (!$produk) return;

        $formattedDate  = \Carbon\Carbon::parse($tanggal)->format('d/m/Y');
        $namaSupplier   = $produk->supplier?->name ?? '';
        $supplierSuffix = $namaSupplier ? " dari supplier {$namaSupplier}" : '';

        $set('keterangan', "Stok masuk {$produk->nama_produk} {$jumlah} item pada {$formattedDate}{$supplierSuffix}");
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListStokMasuks::route('/'),
            'create' => Pages\CreateStokMasuk::route('/create'),
            'edit'   => Pages\EditStokMasuk::route('/{record}/edit'),
        ];
    }
}