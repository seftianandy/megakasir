<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Models\DetailTransaksi;
use App\Models\Produk;
use App\Models\StokMasuk;
use App\Models\Supplier;
use App\Filament\Clusters\Pelaporan;
use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProdukTerlarisExport;
use App\Exports\ProdukJarangTerjualExport;
use App\Exports\ProdukTidakLakuExport;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Grid;

class LaporanProdukTerlaris extends Page implements HasForms
{
    use InteractsWithForms, HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-fire';
    protected static string $view = 'filament.clusters.pelaporan.pages.laporan-produk-terlaris';
    protected static ?string $cluster = Pelaporan::class;
    protected static ?int $navigationSort = 4;
    protected static ?string $navigationLabel = 'Analisa Produk';

    public ?string $tanggal_mulai = null;
    public ?string $tanggal_akhir = null;
    public ?string $urutan = 'qty';
    public int $limit = 20;
    public string $mode = 'terlaris'; // terlaris | jarang | tidak_laku
    public ?int $supplier_id = null;

    public function mount(): void
    {
        $this->tanggal_mulai = now()->startOfMonth()->toDateString();
        $this->tanggal_akhir = now()->toDateString();
    }

    protected function getDateRange(): array
    {
        return [
            Carbon::parse($this->tanggal_mulai)->startOfDay(),
            Carbon::parse($this->tanggal_akhir)->endOfDay(),
        ];
    }

    /**
     * Jumlah hari dalam periode yang dipilih
     */
    protected function getPeriodeDays(): int
    {
        return max(1, Carbon::parse($this->tanggal_mulai)->diffInDays(Carbon::parse($this->tanggal_akhir)) + 1);
    }

    protected function getFormSchema(): array
    {
        return [
            Grid::make(12)->schema([

                // === MODE ANALISA ===
                Select::make('mode')
                    ->label('Mode Analisa')
                    ->options([
                        'terlaris'   => '🔥 Produk Terlaris',
                        'jarang'     => '📉 Produk Jarang Terjual',
                        'tidak_laku' => '⚠️ Produk Tidak Laku',
                    ])
                    ->default('terlaris')
                    ->reactive()
                    ->debounce(300)
                    ->required()
                    ->columnSpan(3),

                // === SUPPLIER ===
                Select::make('supplier_id')
                    ->label('Filter Supplier')
                    ->options(Supplier::orderBy('name')->pluck('name', 'id')->toArray())
                    ->placeholder('Semua Supplier')
                    ->searchable()
                    ->nullable()
                    ->reactive()
                    ->debounce(300)
                    ->columnSpan(3),

                // === TANGGAL MULAI ===
                DatePicker::make('tanggal_mulai')
                    ->label('Tanggal Mulai')
                    ->native(false)
                    ->required()
                    ->reactive()
                    ->debounce(500)
                    ->maxDate(fn () => $this->tanggal_akhir ?: now())
                    ->columnSpan(2),

                // === TANGGAL AKHIR ===
                DatePicker::make('tanggal_akhir')
                    ->label('Tanggal Akhir')
                    ->native(false)
                    ->required()
                    ->reactive()
                    ->debounce(500)
                    ->minDate(fn () => $this->tanggal_mulai)
                    ->maxDate(now())
                    ->columnSpan(2),

                // === URUTKAN (hanya tampil di mode terlaris) ===
                Select::make('urutan')
                    ->label('Urutkan')
                    ->options([
                        'qty'      => 'Qty Terjual',
                        'omzet'    => 'Total Omzet',
                        'transaksi'=> 'Jumlah Transaksi',
                    ])
                    ->default('qty')
                    ->reactive()
                    ->debounce(300)
                    ->required()
                    ->hidden(fn () => $this->mode !== 'terlaris')
                    ->columnSpan(2),

                // === LIMIT ===
                Select::make('limit')
                    ->label('Tampilkan')
                    ->options([
                        10     => 'Top 10',
                        20     => 'Top 20',
                        50     => 'Top 50',
                        100    => 'Top 100',
                        999999 => 'Semua',
                    ])
                    ->default(20)
                    ->reactive()
                    ->debounce(300)
                    ->required()
                    ->columnSpan(2),

            ]),
        ];
    }

    // =========================================================
    // PRODUK TERLARIS
    // =========================================================
    public function getProdukTerlarisProperty()
    {
        [$mulai, $akhir] = $this->getDateRange();

        $query = DetailTransaksi::selectRaw('
                produk_id,
                nama_produk,
                kode_produk,
                MAX(barcode) as barcode,
                COUNT(DISTINCT transaksi_id) as jumlah_transaksi,
                SUM(qty_real) as total_qty,
                SUM(total_akhir) as total_omzet,
                AVG(harga_satuan) as harga_rata_rata
            ')
            ->whereHas('transaksi', function ($q) use ($mulai, $akhir) {
                $q->whereBetween('tanggal_transaksi', [$mulai, $akhir])
                  ->where('status_transaksi', '!=', 'batal');
            })
            ->groupBy('produk_id', 'nama_produk', 'kode_produk');

        // Filter supplier
        if ($this->supplier_id) {
            $query->whereHas('produk', fn($q) => $q->where('supplier_id', $this->supplier_id));
        }

        switch ($this->urutan) {
            case 'omzet':    $query->orderByDesc('total_omzet'); break;
            case 'transaksi':$query->orderByDesc('jumlah_transaksi'); break;
            default:         $query->orderByDesc('total_qty'); break;
        }

        if ($this->limit != 999999) {
            $query->limit($this->limit);
        }

        return $query->get();
    }

    // =========================================================
    // PRODUK JARANG TERJUAL
    // Definisi: terjual pada periode ini, tapi qty-nya rendah
    // (di bawah rata-rata penjualan semua produk pada periode tsb)
    // =========================================================
    public function getProdukJarangTerjualProperty()
    {
        [$mulai, $akhir] = $this->getDateRange();
        $periodeDays = $this->getPeriodeDays();

        // Ambil semua produk yang terjual pada periode
        $queryPenjualan = DetailTransaksi::selectRaw('
                produk_id,
                nama_produk,
                kode_produk,
                MAX(barcode) as barcode,
                COUNT(DISTINCT transaksi_id) as jumlah_transaksi,
                SUM(qty_real) as total_qty,
                SUM(total_akhir) as total_omzet,
                AVG(harga_satuan) as harga_rata_rata
            ')
            ->whereHas('transaksi', function ($q) use ($mulai, $akhir) {
                $q->whereBetween('tanggal_transaksi', [$mulai, $akhir])
                  ->where('status_transaksi', '!=', 'batal');
            })
            ->groupBy('produk_id', 'nama_produk', 'kode_produk');

        if ($this->supplier_id) {
            $queryPenjualan->whereHas('produk', fn($q) => $q->where('supplier_id', $this->supplier_id));
        }

        $semuaPenjualan = $queryPenjualan->get();

        if ($semuaPenjualan->isEmpty()) {
            return collect();
        }

        // Rata-rata qty per produk
        $rataRataQty = $semuaPenjualan->avg('total_qty');

        // Ambil produk dengan qty < rata-rata (jarang terjual)
        $jarang = $semuaPenjualan
            ->filter(fn($p) => $p->total_qty < $rataRataQty)
            ->sortBy('total_qty')
            ->values();

        if ($this->limit != 999999) {
            $jarang = $jarang->take($this->limit);
        }

        // Gabungkan dengan data restok & analisa
        return $jarang->map(function ($item) use ($periodeDays, $mulai, $akhir) {
            return $this->enrichWithAnalisa($item, $periodeDays, $mulai, $akhir, 'jarang');
        });
    }

    // =========================================================
    // PRODUK TIDAK LAKU
    // Definisi: produk aktif yang SAMA SEKALI tidak terjual
    // pada periode yang dipilih
    // =========================================================
    public function getProdukTidakLakuProperty()
    {
        [$mulai, $akhir] = $this->getDateRange();
        $periodeDays = $this->getPeriodeDays();

        // ID produk yang terjual pada periode
        $terjualIds = DetailTransaksi::whereHas('transaksi', function ($q) use ($mulai, $akhir) {
                $q->whereBetween('tanggal_transaksi', [$mulai, $akhir])
                  ->where('status_transaksi', '!=', 'batal');
            })
            ->pluck('produk_id')
            ->unique();

        // Produk aktif yang TIDAK ada di daftar terjual
        $query = Produk::with(['satuanProduk', 'supplier', 'kategoriProduk'])
            ->where('is_active', true)
            ->whereNotIn('id', $terjualIds)
            ->whereHas('kategoriProduk', fn($q) => $q->whereRaw('LOWER(nama_kategori) != ?', ['jasa']));

        if ($this->supplier_id) {
            $query->where('supplier_id', $this->supplier_id);
        }

        $query->orderBy('stok', 'desc'); // produk dengan stok terbesar (paling bermasalah) duluan

        if ($this->limit != 999999) {
            $query->limit($this->limit);
        }

        $tidakLaku = $query->get();

        return $tidakLaku->map(function ($produk) use ($periodeDays, $mulai, $akhir) {
            // Buat objek pseudo mirip DetailTransaksi agar bisa dipakai di view
            $item = (object)[
                'produk_id'        => $produk->id,
                'nama_produk'      => $produk->nama_produk,
                'kode_produk'      => $produk->kode_produk,
                'barcode'          => $produk->barcode,
                'jumlah_transaksi' => 0,
                'total_qty'        => 0,
                'total_omzet'      => 0,
                'harga_rata_rata'  => $produk->harga_jual,
                '_produk'          => $produk,
            ];
            return $this->enrichWithAnalisa($item, $periodeDays, $mulai, $akhir, 'tidak_laku');
        });
    }

    /**
     * Enrichment: tambahkan data stok masuk historis dan analisa anjuran restok
     */
    protected function enrichWithAnalisa($item, int $periodeDays, $mulai, $akhir, string $tipe): object
    {
        $produkId = $item->produk_id;

        // Rata-rata restok (stok masuk) dalam 90 hari terakhir
        $stokMasukHistory = StokMasuk::where('produk_id', $produkId)
            ->where('tanggal_masuk', '>=', now()->subDays(90))
            ->get();

        $totalMasuk90Hari = $stokMasukHistory->sum('jumlah');
        $jumlahRestok90Hari = $stokMasukHistory->count(); // berapa kali restok
        $rataRestokPerKali = $jumlahRestok90Hari > 0 ? round($totalMasuk90Hari / $jumlahRestok90Hari) : 0;

        // Rata-rata penjualan per hari dalam periode
        $qtyTerjual = (int)($item->total_qty ?? 0);
        $rataJualPerHari = $periodeDays > 0 ? round($qtyTerjual / $periodeDays, 2) : 0;

        // Rata-rata penjualan per 30 hari (proyeksi bulanan)
        $proyeksiJual30Hari = round($rataJualPerHari * 30);

        // Stok saat ini
        $produkModel = isset($item->_produk)
            ? $item->_produk
            : Produk::find($produkId);

        $stokSaatIni = $produkModel?->stok ?? 0;

        // Perkiraan habis (hari)
        $perkiraanHabisDays = $rataJualPerHari > 0
            ? round($stokSaatIni / $rataJualPerHari)
            : null;

        // Anjuran restok = proyeksi 30 hari + buffer 20%
        $anjuranRestok = $proyeksiJual30Hari > 0
            ? (int) ceil($proyeksiJual30Hari * 1.2)
            : ($rataRestokPerKali > 0 ? (int) ceil($rataRestokPerKali * 0.5) : 0);

        // Batas aman: jangan restok melebihi biasanya kecuali sangat perlu
        $batasAmanRestok = $rataRestokPerKali > 0
            ? min($anjuranRestok, (int) ceil($rataRestokPerKali * 0.5))
            : $anjuranRestok;

        // Generate pesan analisa
        $analisa = $this->generateAnalisa(
            $tipe,
            $qtyTerjual,
            $rataJualPerHari,
            $proyeksiJual30Hari,
            $stokSaatIni,
            $rataRestokPerKali,
            $batasAmanRestok,
            $perkiraanHabisDays,
            $periodeDays,
            $produkModel
        );

        // $item bisa berupa model Eloquent (mode terlaris/jarang) atau stdClass
        // (mode tidak laku). Cast (array) pada model Eloquent menghasilkan key
        // ter-mangle (\0*\0attributes), bukan atribut flat — gunakan
        // getAttributes() agar nama_produk/total_qty dll tetap terbawa.
        $itemArray = $item instanceof \Illuminate\Database\Eloquent\Model
            ? $item->getAttributes()
            : (array) $item;

        return (object) array_merge($itemArray, [
            'barcode'               => $produkModel?->barcode ?? ($item->barcode ?? '-'),
            'rata_jual_per_hari'    => $rataJualPerHari,
            'proyeksi_jual_30_hari' => $proyeksiJual30Hari,
            'stok_saat_ini'         => $stokSaatIni,
            'rata_restok_per_kali'  => $rataRestokPerKali,
            'jumlah_restok_90_hari' => $jumlahRestok90Hari,
            'batas_aman_restok'     => $batasAmanRestok,
            'anjuran_restok'        => $anjuranRestok,
            'perkiraan_habis_days'  => $perkiraanHabisDays,
            'analisa'               => $analisa,
            'supplier_name'         => $produkModel?->supplier?->name ?? '-',
            'satuan'                => $produkModel?->satuanProduk?->nama_satuan ?? 'unit',
            'tipe_analisa'          => $tipe,
        ]);
    }

    /**
     * Generate teks analisa & anjuran berdasarkan data
     */
    protected function generateAnalisa(
        string $tipe,
        int $qtyTerjual,
        float $rataJualPerHari,
        int $proyeksiJual30Hari,
        int $stokSaatIni,
        int $rataRestokPerKali,
        int $batasAmanRestok,
        ?int $perkiraanHabisDays,
        int $periodeDays,
        ?Produk $produk
    ): array {
        $pesan = [];
        $rekomendasi = [];
        $level = 'warning'; // info | warning | danger

        $namaSatuan = $produk?->satuanProduk?->nama_satuan ?? 'unit';

        if ($tipe === 'tidak_laku') {
            $level = 'danger';
            $pesan[] = "Produk ini tidak terjual sama sekali dalam {$periodeDays} hari terakhir.";

            if ($stokSaatIni > 0) {
                $pesan[] = "Saat ini masih tersedia {$stokSaatIni} {$namaSatuan} di gudang.";

                if ($rataRestokPerKali > 0) {
                    $pesan[] = "Sebelumnya Anda biasa restok ±{$rataRestokPerKali} {$namaSatuan} per kali pengiriman.";
                    $rekomendasi[] = "⚠️ Hentikan restok sementara hingga stok terjual habis.";
                    $rekomendasi[] = "💡 Pertimbangkan promosi atau diskon untuk menghabiskan stok sebesar {$stokSaatIni} {$namaSatuan}.";
                } else {
                    $rekomendasi[] = "⚠️ Evaluasi apakah produk ini masih relevan untuk dijual.";
                    $rekomendasi[] = "💡 Coba promosi atau bundling dengan produk lain.";
                }
            } else {
                $pesan[] = "Stok sudah habis dan tidak ada penjualan — produk ini mungkin sudah tidak relevan.";
                $rekomendasi[] = "✅ Tidak perlu restok. Pertimbangkan untuk menonaktifkan produk ini.";
            }

        } elseif ($tipe === 'jarang') {
            $level = 'warning';
            $pesan[] = "Produk ini terjual hanya {$qtyTerjual} {$namaSatuan} dalam {$periodeDays} hari (rata-rata {$rataJualPerHari} {$namaSatuan}/hari).";
            $pesan[] = "Proyeksi penjualan 30 hari ke depan: ±{$proyeksiJual30Hari} {$namaSatuan}.";

            if ($stokSaatIni > 0 && $perkiraanHabisDays !== null) {
                if ($perkiraanHabisDays > 90) {
                    $pesan[] = "Dengan laju penjualan saat ini, stok diperkirakan habis dalam >{$perkiraanHabisDays} hari.";
                    $level = 'danger';
                    $rekomendasi[] = "⚠️ Stok terlalu besar dibanding permintaan. Kurangi atau tunda pembelian berikutnya.";
                } else {
                    $pesan[] = "Stok diperkirakan habis dalam ±{$perkiraanHabisDays} hari.";
                }
            }

            if ($rataRestokPerKali > 0) {
                $pesan[] = "Biasanya restok ±{$rataRestokPerKali} {$namaSatuan} per kedatangan.";

                if ($batasAmanRestok < $rataRestokPerKali) {
                    $rekomendasi[] = "📦 Anjuran restok: kurangi menjadi ±{$batasAmanRestok} {$namaSatuan} per order (dari biasanya {$rataRestokPerKali} {$namaSatuan}).";
                } else {
                    $rekomendasi[] = "📦 Anjuran restok: ±{$batasAmanRestok} {$namaSatuan} sudah cukup untuk ~30 hari ke depan.";
                }

                $rekomendasi[] = "💡 Produk kurang diminati — pertimbangkan promosi atau cek harga kompetitor.";
            } else {
                $rekomendasi[] = "📦 Anjuran restok (jika diperlukan): ±{$proyeksiJual30Hari} {$namaSatuan} untuk kebutuhan 30 hari.";
                $rekomendasi[] = "💡 Perhatikan tren permintaan sebelum melakukan restok besar.";
            }
        }

        return [
            'level'       => $level,
            'pesan'       => $pesan,
            'rekomendasi' => $rekomendasi,
        ];
    }

    // =========================================================
    // COMPUTED PROPERTIES RINGKASAN
    // =========================================================
    public function getTotalProdukTerjualProperty(): int
    {
        return $this->produkTerlaris->count();
    }

    public function getTotalQtyKeseluruhanProperty(): int
    {
        return $this->produkTerlaris->sum('total_qty');
    }

    public function getTotalOmzetKeseluruhanProperty(): float
    {
        return $this->produkTerlaris->sum('total_omzet');
    }

    public function getTotalJarangProperty(): int
    {
        return $this->produkJarangTerjual->count();
    }

    public function getTotalTidakLakuProperty(): int
    {
        return $this->produkTidakLaku->count();
    }

    public function getNamaSupplierActiveProperty(): string
    {
        if (!$this->supplier_id) return 'Semua Supplier';
        return Supplier::find($this->supplier_id)?->name ?? 'Semua Supplier';
    }

    // =========================================================
    // EXPORT
    // =========================================================
    public function exportExcel()
    {
        $data = [
            'produk_terlaris' => $this->produkTerlaris,
            'tanggal_mulai'   => $this->tanggal_mulai,
            'tanggal_akhir'   => $this->tanggal_akhir,
            'urutan'          => $this->urutan,
            'ringkasan'       => [
                'total_produk' => $this->totalProdukTerjual,
                'total_qty'    => $this->totalQtyKeseluruhan,
                'total_omzet'  => $this->totalOmzetKeseluruhan,
            ],
        ];

        return Excel::download(
            new ProdukTerlarisExport($data),
            'laporan-produk-terlaris-' . $this->tanggal_mulai . '-sd-' . $this->tanggal_akhir . '.xlsx'
        );
    }

    public function exportExcelJarang()
    {
        return Excel::download(
            new ProdukJarangTerjualExport(
                $this->produkJarangTerjual->toArray(),
                $this->tanggal_mulai,
                $this->tanggal_akhir,
                $this->namaSupplierActive
            ),
            'laporan-produk-jarang-terjual-' . $this->tanggal_mulai . '-sd-' . $this->tanggal_akhir . '.xlsx'
        );
    }

    public function exportExcelTidakLaku()
    {
        return Excel::download(
            new ProdukTidakLakuExport(
                $this->produkTidakLaku->toArray(),
                $this->tanggal_mulai,
                $this->tanggal_akhir,
                $this->namaSupplierActive
            ),
            'laporan-produk-tidak-laku-' . $this->tanggal_mulai . '-sd-' . $this->tanggal_akhir . '.xlsx'
        );
    }
}
