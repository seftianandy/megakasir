<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\StokMasuk;
use App\Models\Pengeluaran;
use App\Models\OpeningBalance;
use App\Filament\Clusters\Pelaporan;
use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\NeracaExport;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LaporanNeraca extends Page implements HasForms
{
    use InteractsWithForms, HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-scale';
    protected static string $view = 'filament.clusters.pelaporan.pages.laporan-neraca';
    protected static ?string $cluster = Pelaporan::class;
    protected static ?int $navigationSort = 7;
    protected static ?string $navigationLabel = 'Laporan Neraca';

    public ?string $tanggal = null;

    public function mount(): void
    {
        $this->tanggal = now()->toDateString();
    }

    protected function getEndOfDate(): Carbon
    {
        return Carbon::parse($this->tanggal)->endOfDay();
    }

    protected function getFormSchema(): array
    {
        return [
            DatePicker::make('tanggal')
                ->label('Per Tanggal')
                ->native(false)
                ->required()
                ->maxDate(now())
                ->reactive()
                ->debounce(500),
        ];
    }

    // ========== HELPER: GET OPENING BALANCE ==========
    protected function getOpeningBalance()
    {
        return OpeningBalance::getByDate($this->tanggal);
    }

    protected function getCutoffDate(): string
    {
        $ob = $this->getOpeningBalance();
        return $ob ? $ob->tanggal_cutoff : '1970-01-01';
    }

    // ========== AKTIVA (ASET) ==========

    /**
     * Kas dengan include pemasukan operasional
     */
    // public function getKasProperty(): float
    // {
    //     $endDate = $this->getEndOfDate();
    //     $cutoffDate = $this->getCutoffDate();
    //     $ob = $this->getOpeningBalance();

    //     // Kas awal dari opening balance
    //     $kasAwal = $ob ? $ob->kas_awal : 0;

    //     // Pemasukan dari transaksi penjualan
    //     $pemasukanPenjualan = Transaksi::where('tanggal_transaksi', '>', $cutoffDate)
    //         ->where('tanggal_transaksi', '<=', $endDate)
    //         ->where('status_transaksi', '!=', 'batal')
    //         ->sum('total_bayar');

    //     // Pemasukan operasional dari tabel pemasukan
    //     $pemasukanOperasional = \App\Models\Pemasukan::operasional()
    //         ->where('tanggal', '>', $cutoffDate)
    //         ->where('tanggal', '<=', $endDate)
    //         ->sum('jumlah');

    //     // Pengeluaran untuk pembelian
    //     $pengeluaranPembelian = StokMasuk::where('tanggal_masuk', '>', $cutoffDate)
    //         ->where('tanggal_masuk', '<=', $endDate)
    //         ->sum(DB::raw('jumlah * harga_beli'));

    //     // Pengeluaran operasional
    //     $pengeluaranOperasional = 0;
    //     if (Schema::hasTable('pengeluarans')) {
    //         $pengeluaranOperasional = Pengeluaran::where(function ($query) use ($cutoffDate, $endDate) {
    //                 $query->whereBetween('tanggal', [$cutoffDate, $endDate])
    //                     ->orWhereBetween('tanggal_pengeluaran', [$cutoffDate, $endDate]);
    //             })
    //             ->whereNull('stok_masuk_id') // Hanya pengeluaran operasional, bukan pembelian
    //             ->get()
    //             ->sum(function ($item) {
    //                 return $item->jumlah ?? $item->jumlah_pengeluaran ?? 0;
    //             });
    //     }

    //     return $kasAwal + $pemasukanPenjualan + $pemasukanOperasional - $pengeluaranPembelian - $pengeluaranOperasional;
    // }

    public function getKasProperty(): float
    {
        $endDate = $this->getEndOfDate();

        $totalPemasukan = \App\Models\Pemasukan::where('tanggal', '<=', $endDate)
            ->sum('jumlah');

        // Kas dari penjualan lunas (dibayar penuh saat transaksi).
        // Exclude transaksi yang pernah lewat kasbon (lalu lunas karena dicicil penuh) —
        // sudah terhitung lewat $totalKasbonDibayar di bawah berdasarkan PembayaranKasbon.
        $totalPenjualanLunas = Transaksi::where('tanggal_transaksi', '<=', $endDate)
            ->where('status_transaksi', '!=', 'batal')
            ->where('status_pembayaran', 'lunas')
            ->whereDoesntHave('pembayaranKasbon')
            ->sum('total_bayar');

        // Kas dari kasbon/cicilan: jumlahkan SEMUA pembayaran yang benar-benar masuk
        // (DP awal + pelunasan susulan), bukan hanya total_bayar transaksi awal
        $totalKasbonDibayar = \App\Models\PembayaranKasbon::where('tanggal_bayar', '<=', $endDate)
            ->whereHas('transaksi', fn ($q) => $q->where('status_transaksi', '!=', 'batal'))
            ->sum('jumlah_bayar');

        $totalPenjualan = $totalPenjualanLunas + $totalKasbonDibayar;

        // Pengeluaran tunai riil (operasional + pembelian stok).
        // stok_keluar_id (kerugian/write-off barang) dikecualikan karena bukan
        // pengeluaran kas, melainkan penyusutan nilai persediaan yang sudah
        // tercermin lewat berkurangnya sisa_terkecil di persediaanBarang.
        // Filter tanggal cek kedua kolom (format baru & lama) -- kolom 'tanggal' mentah
        // di DB sering NULL untuk baris yang dibuat lewat field legacy.
        $totalPengeluaranTunai = Pengeluaran::where(function ($query) use ($endDate) {
                $query->where('tanggal', '<=', $endDate)
                    ->orWhere('tanggal_pengeluaran', '<=', $endDate);
            })
            ->whereNull('stok_keluar_id')
            ->get()
            ->sum(fn ($item) => $item->jumlah ?? $item->jumlah_pengeluaran ?? 0);

        // Persediaan TIDAK dikurangkan lagi di sini: nilai pembelian stok
        // sudah terhitung sebagai pengeluaran tunai di atas, jadi mengurangi
        // persediaan sekali lagi akan menghitung biayanya dua kali.
        return $totalPemasukan + $totalPenjualan - $totalPengeluaranTunai;
    }

    public function getPiutangProperty(): float
    {
        $endDate = $this->getEndOfDate();

        // Total piutang yang masih outstanding sampai tanggal laporan
        $totalPiutang = Transaksi::where('tanggal_transaksi', '<=', $endDate)
            ->whereIn('status_pembayaran', ['kasbon', 'cicilan'])
            ->where('status_transaksi', '!=', 'batal')
            ->sum('sisa_pembayaran');

        return $totalPiutang;
    }

    /**
     * ✅ DIPERBAIKI: Nilai persediaan berdasarkan FIFO (sisa_jumlah × harga_beli per batch)
     */
    public function getPersediaanBarangProperty(): float
    {
        $nilaiPersediaan = StokMasuk::where('sisa_terkecil', '>', 0)
            ->get()
            ->sum(function ($batch) {
                // gunakan helper konversi harga beli per unit
                $produk = $batch->produk;
                $hargaEceran = $produk?->hargaEceran()->first();

                $hargaPerUnit = $batch->harga_beli;
                if ($hargaEceran && $batch->satuan_id == $hargaEceran->satuan_paket_id) {
                    $isiPerPack = $hargaEceran->jumlah_per_paket ?? 1;
                    if ($isiPerPack > 0) {
                        $hargaPerUnit = $batch->harga_beli / $isiPerPack;
                    }
                }

                return $batch->sisa_terkecil * $hargaPerUnit;
            });

        return $nilaiPersediaan;
    }

    public function getTotalAktivaLancarProperty(): float
    {
        return $this->kas + $this->piutang + $this->persediaanBarang;
    }

    // Aktiva Tetap
    public function getAktivaTetapProperty(): float
    {
        return 0;
    }

    public function getTotalAktivaProperty(): float
    {
        return $this->totalAktivaLancar + $this->aktivaTetap;
    }

    // ========== PASSIVA (KEWAJIBAN + EKUITAS) ==========

    // Kewajiban Lancar
    public function getUtangProperty(): float
    {
        $ob = $this->getOpeningBalance();
        return $ob ? $ob->utang_awal : 0;
    }

    public function getTotalKewajibanProperty(): float
    {
        return $this->utang;
    }

    /**
     * Modal Awal = saldo modal pada opening balance terakhir + modal tambahan
     * (Pemasukan::saldoAwal) yang masuk setelah tanggal cutoff tersebut.
     * Dihitung independen dari Aktiva agar validasi neraca bermakna.
     */
    public function getModalAwalProperty(): float
    {
        $endDate = $this->getEndOfDate();
        $cutoffDate = $this->getCutoffDate();
        $ob = $this->getOpeningBalance();

        $modalAwalSnapshot = $ob ? $ob->modal_awal : 0;

        $modalTambahan = \App\Models\Pemasukan::saldoAwal()
            ->where('tanggal', '>', $cutoffDate)
            ->where('tanggal', '<=', $endDate)
            ->sum('jumlah');

        return $modalAwalSnapshot + $modalTambahan;
    }

    // public function getLabaDitahanProperty(): float
    // {
    //     $endDate = $this->getEndOfDate();
    //     $cutoffDate = $this->getCutoffDate();
    //     $ob = $this->getOpeningBalance();

    //     // Laba ditahan awal
    //     $labaDitahanAwal = $ob ? $ob->laba_ditahan_awal : 0;

    //     // Laba berjalan setelah cutoff (sudah FIFO karena laba_kotor dihitung saat transaksi)
    //     $labaBerjalan = \App\Models\DetailTransaksi::whereHas('transaksi', function ($q) use ($endDate, $cutoffDate) {
    //         $q->where('tanggal_transaksi', '>', $cutoffDate)
    //             ->where('tanggal_transaksi', '<=', $endDate)
    //             ->where('status_transaksi', '!=', 'batal');
    //     })->sum('laba_kotor');

    //     return $labaDitahanAwal + $labaBerjalan;
    // }

    public function getLabaDitahanProperty(): float
    {
        $endDate = $this->getEndOfDate();

        $penjualan = Transaksi::where('tanggal_transaksi', '<=', $endDate)
            ->where('status_transaksi', '!=', 'batal')
            ->get();

        $labaKotor = $penjualan->sum(function ($trx) {
            return $trx->grand_total - $trx->detailTransaksi->sum('total_hpp');
        });

        // ✅ HANYA PENGELUARAN OPERASIONAL
        // Filter tanggal cek kedua kolom (format baru & lama), dan sum lewat accessor
        // getJumlahAttribute() agar baris lama yang hanya punya jumlah_pengeluaran
        // (kolom jumlah NULL di DB) tidak hilang dari perhitungan.
        $bebanOperasional = Pengeluaran::where(function ($query) use ($endDate) {
                $query->where('tanggal', '<=', $endDate)
                    ->orWhere('tanggal_pengeluaran', '<=', $endDate);
            })
            ->whereNull('stok_masuk_id')
            ->whereNull('stok_keluar_id')
            ->get()
            ->sum(fn ($item) => $item->jumlah ?? $item->jumlah_pengeluaran ?? 0);

        return $labaKotor - $bebanOperasional;
    }

    public function getPenarikanModalProperty(): float
    {
        return 0;
    }

    /**
     * Total Modal = Modal Awal + Laba Ditahan - Penarikan Modal.
     * Dihitung dari komponennya sendiri (bukan dipaksa = totalAktiva - totalKewajiban)
     * supaya getNeracaBalanceProperty() bisa benar-benar mendeteksi selisih.
     */
    public function getTotalModalProperty(): float
    {
        return $this->modalAwal + $this->labaDitahan - $this->penarikanModal;
    }

    public function getTotalPassivaProperty(): float
    {
        return $this->totalKewajiban + $this->totalModal;
    }

    // Validasi Neraca
    public function getNeracaBalanceProperty(): bool
    {
        return abs($this->totalAktiva - $this->totalPassiva) < 0.01;
    }

    public function getSelisihProperty(): float
    {
        return $this->totalAktiva - $this->totalPassiva;
    }

    public function exportExcel()
    {
        $toko = \App\Models\PengaturanToko::first();

        $data = [
            'tanggal' => $this->tanggal,
            'aktiva' => [
                'kas' => $this->kas,
                'piutang' => $this->piutang,
                'persediaan_barang' => $this->persediaanBarang,
                'total_aktiva_lancar' => $this->totalAktivaLancar,
                'aktiva_tetap' => $this->aktivaTetap,
                'total_aktiva' => $this->totalAktiva,
            ],
            'passiva' => [
                'utang' => $this->utang,
                'total_kewajiban' => $this->totalKewajiban,
                'modal_awal' => $this->modalAwal,
                'laba_ditahan' => $this->labaDitahan,
                'penarikan_modal' => $this->penarikanModal,
                'total_modal' => $this->totalModal,
                'total_passiva' => $this->totalPassiva,
            ],
            'neraca_balance' => $this->neracaBalance,
            'selisih' => $this->selisih,
        ];

        return Excel::download(
            new NeracaExport($data, $toko),
            'laporan-neraca-' . $this->tanggal . '.xlsx'
        );
    }

    public function exportPDF()
    {
        $toko = \App\Models\PengaturanToko::first();

        $data = [
            'tanggal' => \Carbon\Carbon::parse($this->tanggal)->format('d F Y'),
            'toko' => $toko,
            'aktiva' => [
                'kas' => $this->kas,
                'piutang' => $this->piutang,
                'persediaan_barang' => $this->persediaanBarang,
                'total_aktiva_lancar' => $this->totalAktivaLancar,
                'aktiva_tetap' => $this->aktivaTetap,
                'total_aktiva' => $this->totalAktiva,
            ],
            'passiva' => [
                'utang' => $this->utang,
                'total_kewajiban' => $this->totalKewajiban,
                'modal_awal' => $this->modalAwal,
                'laba_ditahan' => $this->labaDitahan,
                'penarikan_modal' => $this->penarikanModal,
                'total_modal' => $this->totalModal,
                'total_passiva' => $this->totalPassiva,
            ],
            'neraca_balance' => $this->neracaBalance,
        ];

        $pdf = Pdf::loadView('exports.laporan-neraca', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->download('laporan-neraca-' . $this->tanggal . '.pdf');
    }
}
