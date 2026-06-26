<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Models\Transaksi;
use App\Models\StokMasuk;
use App\Models\Pengeluaran;
use App\Models\DetailTransaksi;
use App\Filament\Clusters\Pelaporan;
use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\KeuanganExport;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Filament\Forms\Components\Grid;

class LaporanKeuangan extends Page implements HasForms
{
    use InteractsWithForms, HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';
    protected static string $view = 'filament.clusters.pelaporan.pages.laporan-keuangan';
    protected static ?string $cluster = Pelaporan::class;
    protected static ?int $navigationSort = 6;
    protected static ?string $navigationLabel = 'Laporan Keuangan';

    public ?string $tanggal_mulai = null;
    public ?string $tanggal_akhir = null;

    public function mount(): void
    {
        $this->tanggal_mulai = now()->startOfMonth()->toDateString();
        $this->tanggal_akhir = now()->toDateString();
    }

    public function getPeriodeLabelProperty(): string
    {
        return Carbon::parse($this->tanggal_mulai)->format('d F Y')
            . ' s/d '
            . Carbon::parse($this->tanggal_akhir)->format('d F Y');
    }

    protected function getStartDate(): Carbon
    {
        return Carbon::parse($this->tanggal_mulai)->startOfDay();
    }

    protected function getEndDate(): Carbon
    {
        return Carbon::parse($this->tanggal_akhir)->endOfDay();
    }

    protected function getFormSchema(): array
    {
        return [
            Grid::make(12)->schema([

                DatePicker::make('tanggal_mulai')
                    ->label('Tanggal Mulai')
                    ->native(false)
                    ->required()
                    ->reactive()
                    ->debounce(500)
                    ->columnSpan(6),

                DatePicker::make('tanggal_akhir')
                    ->label('Tanggal Akhir')
                    ->native(false)
                    ->required()
                    ->reactive()
                    ->debounce(500)
                    ->maxDate(now())
                    ->columnSpan(6),

            ]),
        ];
    }

    // ========== PEMASUKAN ==========

    /**
     * Pemasukan dari penjualan tunai (lunas)
     */
    public function getPemasukanPenjualanProperty(): float
    {
        return Transaksi::whereBetween('tanggal_transaksi', [$this->getStartDate(), $this->getEndDate()])
            ->where('status_pembayaran', 'lunas')
            ->where('status_transaksi', '!=', 'batal')
            // Transaksi yang pernah lewat kasbon (lalu lunas karena dicicil penuh) sudah
            // terhitung lewat getPemasukanKasbonProperty() berdasarkan PembayaranKasbon;
            // exclude di sini agar tidak dihitung dua kali.
            ->whereDoesntHave('pembayaranKasbon')
            ->sum('total_bayar');
    }

    /**
     * Pemasukan dari pembayaran kasbon/cicilan
     */
    public function getPemasukanKasbonProperty(): float
    {
        // Uang kasbon/cicilan yang benar-benar diterima pada periode ini
        // (mencakup DP awal & pelunasan susulan, berdasarkan tanggal_bayar masing-masing,
        // bukan hanya total_bayar transaksi yang terikat ke tanggal_transaksi awal)
        return \App\Models\PembayaranKasbon::whereBetween('tanggal_bayar', [$this->getStartDate(), $this->getEndDate()])
            ->whereHas('transaksi', function ($query) {
                $query->where('status_transaksi', '!=', 'batal');
            })
            ->sum('jumlah_bayar');
    }

    /**
     * BARU: Pemasukan operasional dari tabel pemasukan
     */
    public function getPemasukanLainProperty(): float
    {
        // Pemasukan operasional (bukan saldo awal)
        return \App\Models\Pemasukan::operasional()
            ->whereBetween('tanggal', [$this->getStartDate(), $this->getEndDate()])
            ->sum('jumlah');
    }

    /**
     * Total pemasukan
     */
    public function getTotalPemasukanProperty(): float
    {
        return $this->pemasukanPenjualan + $this->pemasukanKasbon + $this->pemasukanLain;
    }

    // ========== PENGELUARAN ==========

    /**
     * Pengeluaran untuk pembelian/restok barang
     */
    public function getPengeluaranPembelianProperty(): float
    {
        return StokMasuk::whereBetween('tanggal_masuk', [$this->getStartDate(), $this->getEndDate()])
            ->sum(DB::raw('jumlah * harga_beli'));
    }

    /**
     * Pengeluaran operasional (gaji, listrik, dll)
     */
    public function getPengeluaranOperasionalProperty(): float
    {
        if (!Schema::hasTable('pengeluarans')) {
            return 0;
        }

        return Pengeluaran::where(function ($query) {
                $query->whereBetween('tanggal', [$this->getStartDate(), $this->getEndDate()])
                      ->orWhereBetween('tanggal_pengeluaran', [$this->getStartDate(), $this->getEndDate()]);
            })
            ->whereNull('stok_masuk_id') // Hanya pengeluaran operasional
            ->get()
            ->sum(function ($item) {
                return $item->jumlah ?? $item->jumlah_pengeluaran ?? 0;
            });
    }

    /**
     * Total pengeluaran
     */
    public function getTotalPengeluaranProperty(): float
    {
        return $this->pengeluaranPembelian + $this->pengeluaranOperasional;
    }

    // ========== LABA RUGI ==========

    /**
     * Laba kotor dari penjualan
     */
    public function getLabaKotorProperty(): float
    {
        return DetailTransaksi::whereHas('transaksi', function ($query) {
            $query->whereBetween('tanggal_transaksi', [$this->getStartDate(), $this->getEndDate()])
                  ->where('status_transaksi', '!=', 'batal');
        })->sum('laba_kotor');
    }

    /**
     * Laba bersih = Laba Kotor - Pengeluaran Operasional
     */
    public function getLabaBersihProperty(): float
    {
        return $this->labaKotor - $this->totalPengeluaran;
    }

    // ========== ARUS KAS ==========

    /**
     * Arus kas bersih = Total Pemasukan - Total Pengeluaran
     */
    public function getArusKasBersihProperty(): float
    {
        return $this->totalPemasukan - $this->totalPengeluaran;
    }

    // ========== DATA UNTUK EXPORT ==========

    public function getRingkasanProperty(): array
    {
        return [
            'pemasukan_penjualan' => $this->pemasukanPenjualan,
            'pemasukan_kasbon' => $this->pemasukanKasbon,
            'pemasukan_lain' => $this->pemasukanLain,
            'total_pemasukan' => $this->totalPemasukan,
            'pengeluaran_pembelian' => $this->pengeluaranPembelian,
            'pengeluaran_operasional' => $this->pengeluaranOperasional,
            'total_pengeluaran' => $this->totalPengeluaran,
            'laba_kotor' => $this->labaKotor,
            'laba_bersih' => $this->labaBersih,
            'arus_kas_bersih' => $this->arusKasBersih,
        ];
    }

    public function getTransaksiPenjualanProperty()
    {
        return Transaksi::with(['user', 'metodePembayaran'])
            ->whereBetween('tanggal_transaksi', [$this->getStartDate(), $this->getEndDate()])
            ->where('status_transaksi', '!=', 'batal')
            ->orderBy('tanggal_transaksi', 'desc')
            ->get();
    }

    public function getTransaksiPembelianProperty()
    {
        return StokMasuk::with(['produk', 'produk.supplier', 'user'])
            ->whereBetween('tanggal_masuk', [$this->getStartDate(), $this->getEndDate()])
            ->orderBy('tanggal_masuk', 'desc')
            ->get();
    }

    public function getTransaksiPengeluaranProperty()
    {
        if (!Schema::hasTable('pengeluarans')) {
            return collect();
        }

        return Pengeluaran::with(['kategori', 'user'])
            ->where(function ($query) {
                $query->whereBetween('tanggal', [$this->getStartDate(), $this->getEndDate()])
                      ->orWhereBetween('tanggal_pengeluaran', [$this->getStartDate(), $this->getEndDate()]);
            })
            ->whereNull('stok_masuk_id')
            ->orderBy('tanggal', 'desc')
            ->get();
    }

    public function exportExcel()
    {
        $toko = \App\Models\PengaturanToko::first();

        $data = [
            'tanggal_mulai' => Carbon::parse($this->tanggal_mulai)->format('d/m/Y'),
            'tanggal_akhir' => Carbon::parse($this->tanggal_akhir)->format('d/m/Y'),
            'periode_label' => Carbon::parse($this->tanggal_mulai)->format('d/m/Y') . ' s/d ' . Carbon::parse($this->tanggal_akhir)->format('d/m/Y'),
            'ringkasan' => $this->ringkasan,
            'transaksi_penjualan' => $this->transaksiPenjualan,
            'transaksi_pembelian' => $this->transaksiPembelian,
            'transaksi_pengeluaran' => $this->transaksiPengeluaran,
        ];

        return Excel::download(
            new KeuanganExport($data, $toko),
            'laporan-keuangan-' . $this->tanggal_mulai . '-sd-' . $this->tanggal_akhir . '.xlsx'
        );
    }

    public function exportPDF()
    {
        $toko = \App\Models\PengaturanToko::first();

        $data = [
            'tanggal_mulai' => Carbon::parse($this->tanggal_mulai)->format('d F Y'),
            'tanggal_akhir' => Carbon::parse($this->tanggal_akhir)->format('d F Y'),
            'periode_label' => Carbon::parse($this->tanggal_mulai)->format('d F Y') . ' s/d ' . Carbon::parse($this->tanggal_akhir)->format('d F Y'),
            'toko' => $toko,
            'ringkasan' => $this->ringkasan,
            'transaksi_penjualan' => $this->transaksiPenjualan,
            'transaksi_pembelian' => $this->transaksiPembelian,
            'transaksi_pengeluaran' => $this->transaksiPengeluaran,
        ];

        $pdf = Pdf::loadView('exports.laporan-keuangan', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-keuangan-' . $this->tanggal_mulai . '-sd-' . $this->tanggal_akhir . '.pdf');
    }
}
