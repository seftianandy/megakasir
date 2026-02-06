<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OpeningBalance;
use App\Models\Transaksi;
use App\Models\StokMasuk;
use App\Models\Produk;
use App\Models\Pengeluaran;
use App\Models\DetailTransaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HitungOpeningBalance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'neraca:opening-balance {tanggal} {--force : Overwrite existing data}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hitung opening balance untuk cut-off date';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $cutoffDate = $this->argument('tanggal');

        // Validasi format tanggal
        if (!strtotime($cutoffDate)) {
            $this->error("Format tanggal tidak valid! Gunakan: YYYY-MM-DD");
            return 1;
        }

        // Cek apakah sudah ada data
        $existing = OpeningBalance::where('tanggal_cutoff', $cutoffDate)->first();
        if ($existing && !$this->option('force')) {
            $this->warn("Opening balance untuk tanggal {$cutoffDate} sudah ada!");
            if (!$this->confirm('Apakah Anda ingin menimpa data yang ada?')) {
                return 0;
            }
        }

        $this->info("========================================");
        $this->info("MENGHITUNG OPENING BALANCE");
        $this->info("Tanggal Cut-off: {$cutoffDate}");
        $this->info("========================================");
        $this->newLine();

        // 1. Hitung Kas Awal
        $this->info("1️⃣  Menghitung Kas Awal...");
        $kasAwal = $this->hitungKasAwal($cutoffDate);
        $this->line("   💰 Kas Awal: Rp " . number_format($kasAwal, 0, ',', '.'));
        $this->newLine();

        // 2. Hitung Piutang Awal
        $this->info("2️⃣  Menghitung Piutang Awal...");
        $piutangAwal = $this->hitungPiutangAwal($cutoffDate);
        $this->line("   📋 Piutang Awal: Rp " . number_format($piutangAwal, 0, ',', '.'));
        $this->newLine();

        // 3. Hitung Persediaan Awal
        $this->info("3️⃣  Menghitung Persediaan Barang Awal...");
        $persediaanAwal = $this->hitungPersediaanAwal();
        $this->line("   📦 Persediaan Awal: Rp " . number_format($persediaanAwal, 0, ',', '.'));
        $this->newLine();

        // 4. Hitung Laba Ditahan Awal
        $this->info("4️⃣  Menghitung Laba Ditahan Awal...");
        $labaDitahanAwal = $this->hitungLabaDitahanAwal($cutoffDate);
        $this->line("   📈 Laba Ditahan Awal: Rp " . number_format($labaDitahanAwal, 0, ',', '.'));
        $this->newLine();

        // 5. Hitung Total Aktiva
        $totalAktiva = $kasAwal + $piutangAwal + $persediaanAwal;
        $this->info("5️⃣  Total Aktiva Awal: Rp " . number_format($totalAktiva, 0, ',', '.'));
        $this->newLine();

        /// 6. Hitung Modal Awal DARI TABEL PEMASUKAN
        $utangAwal = 0;

        $this->info("6️⃣  Menghitung Modal Awal dari Pemasukan...");
        $modalDariPemasukan = $this->hitungModalDariPemasukan($cutoffDate);

        // Modal awal = Total Aktiva - Utang - Laba Ditahan
        // ATAU bisa langsung pakai dari tabel pemasukan
        $modalAwal = $modalDariPemasukan > 0
            ? $modalDariPemasukan
            : ($totalAktiva - $utangAwal - $labaDitahanAwal);

        $this->line("   💵 Modal Awal: Rp " . number_format($modalAwal, 0, ',', '.'));
        $this->newLine();

        // 7. Simpan ke database
        $this->info("7️⃣  Menyimpan ke database...");

        $openingBalance = OpeningBalance::updateOrCreate(
            ['tanggal_cutoff' => $cutoffDate],
            [
                'modal_awal' => $modalAwal,
                'kas_awal' => $kasAwal,
                'piutang_awal' => $piutangAwal,
                'persediaan_awal' => $persediaanAwal,
                'utang_awal' => $utangAwal,
                'laba_ditahan_awal' => $labaDitahanAwal,
                'keterangan' => 'Opening balance otomatis dihitung dari data historis sampai dengan ' . $cutoffDate
            ]
        );

        $this->newLine();
        $this->info("========================================");
        $this->info("✅ OPENING BALANCE BERHASIL DIHITUNG!");
        $this->info("========================================");
        $this->newLine();

        // Tampilkan ringkasan
        $this->table(
            ['AKTIVA', 'Nilai (Rp)'],
            [
                ['Kas', number_format($kasAwal, 0, ',', '.')],
                ['Piutang', number_format($piutangAwal, 0, ',', '.')],
                ['Persediaan Barang', number_format($persediaanAwal, 0, ',', '.')],
                ['TOTAL AKTIVA', number_format($totalAktiva, 0, ',', '.')],
            ]
        );

        $this->newLine();

        $this->table(
            ['PASSIVA', 'Nilai (Rp)'],
            [
                ['Utang', number_format($utangAwal, 0, ',', '.')],
                ['Modal Awal', number_format($modalAwal, 0, ',', '.')],
                ['Laba Ditahan', number_format($labaDitahanAwal, 0, ',', '.')],
                ['TOTAL PASSIVA', number_format($totalAktiva, 0, ',', '.')],
            ]
        );

        // Validasi balance
        if ($openingBalance->is_balance) {
            $this->info("✅ NERACA BALANCE!");
        } else {
            $this->warn("⚠️  NERACA TIDAK BALANCE!");
            $selisih = $openingBalance->total_aktiva_awal - $openingBalance->total_passiva_awal;
            $this->warn("Selisih: Rp " . number_format(abs($selisih), 0, ',', '.'));
            $this->warn("Aktiva: Rp " . number_format($openingBalance->total_aktiva_awal, 0, ',', '.'));
            $this->warn("Passiva: Rp " . number_format($openingBalance->total_passiva_awal, 0, ',', '.'));
        }

        return 0;
    }

    /**
     * Hitung kas awal sampai cutoff date
     */
    protected function hitungKasAwal($cutoffDate): float
    {
        // Pemasukan dari transaksi penjualan
        $pemasukan = Transaksi::where('tanggal_transaksi', '<', $cutoffDate)
            ->where('status_transaksi', '!=', 'batal')
            ->sum('total_bayar');

        $this->line("   ├─ Pemasukan: Rp " . number_format($pemasukan, 0, ',', '.'));

        // Pengeluaran untuk pembelian stok
        $pengeluaranPembelian = StokMasuk::where('tanggal_masuk', '<', $cutoffDate)
            ->sum(DB::raw('jumlah * harga_beli'));

        $this->line("   ├─ Pengeluaran Pembelian: -Rp " . number_format($pengeluaranPembelian, 0, ',', '.'));

        // Pengeluaran operasional
        $pengeluaranOperasional = 0;
        if (Schema::hasTable('pengeluarans')) {
            $pengeluaranOperasional = Pengeluaran::where(function ($query) use ($cutoffDate) {
                    $query->where('tanggal', '<', $cutoffDate)
                          ->orWhere('tanggal_pengeluaran', '<', $cutoffDate);
                })
                ->whereNull('stok_masuk_id')
                ->get()
                ->sum(function ($item) {
                    return $item->jumlah ?? $item->jumlah_pengeluaran ?? 0;
                });
        }

        $this->line("   ├─ Pengeluaran Operasional: -Rp " . number_format($pengeluaranOperasional, 0, ',', '.'));

        // Modal awal dari pemasukan saldo awal
        $modalAwalKas = \App\Models\Pemasukan::saldoAwal()
                        ->where('tanggal', '<=', $cutoffDate)
                        ->sum('jumlah');

        $this->line("   ├─ Modal Awal (Saldo Awal Kas): Rp " . number_format($modalAwalKas, 0, ',', '.'));

        return $modalAwalKas + $pemasukan - $pengeluaranPembelian - $pengeluaranOperasional;
    }

    /**
     * Hitung piutang awal sampai cutoff date
     */
    protected function hitungPiutangAwal($cutoffDate): float
    {
        $piutang = Transaksi::where('tanggal_transaksi', '<', $cutoffDate)
            ->whereIn('status_pembayaran', ['kasbon', 'cicilan'])
            ->where('status_transaksi', '!=', 'batal')
            ->sum('sisa_pembayaran');

        $jumlahTransaksi = Transaksi::where('tanggal_transaksi', '<', $cutoffDate)
            ->whereIn('status_pembayaran', ['kasbon', 'cicilan'])
            ->where('status_transaksi', '!=', 'batal')
            ->count();

        $this->line("   ├─ Jumlah Transaksi Kasbon/Cicilan: {$jumlahTransaksi}");

        return $piutang;
    }

    /**
     * Hitung persediaan awal berdasarkan FIFO
     */
    protected function hitungPersediaanAwal(): float
    {
        $batches = StokMasuk::with(['produk.hargaEceran'])
            ->where('sisa_terkecil', '>', 0)
            ->get();

        $persediaan = $batches->sum(function ($batch) {
            $hargaPerUnit = $batch->harga_beli;

            $hargaEceran = $batch->produk?->hargaEceran?->first();

            if (
                $hargaEceran &&
                $batch->satuan_id === $hargaEceran->satuan_paket_id &&
                ($hargaEceran->jumlah_per_paket ?? 0) > 0
            ) {
                $hargaPerUnit = $batch->harga_beli / $hargaEceran->jumlah_per_paket;
            }

            return $batch->sisa_terkecil * $hargaPerUnit;
        });

        $jumlahBatch = $batches->count();
        $totalStok   = $batches->sum('sisa_terkecil');

        $this->line("   ├─ Jumlah Batch Aktif: {$jumlahBatch}");
        $this->line("   ├─ Total Unit Tersisa: {$totalStok}");

        return (float) $persediaan;
    }

    /**
     * Hitung laba ditahan sampai cutoff date
     */
    protected function hitungLabaDitahanAwal($cutoffDate): float
    {
        $transaksis = Transaksi::with(['detailTransaksi', 'pengeluarans'])
            ->where('tanggal_transaksi', '<', $cutoffDate)
            ->where('status_transaksi', '!=', 'batal')
            ->get();

        $jumlahTransaksi = $transaksis->count();

        $laba = $transaksis->sum(function ($trx) {
            $totalHpp = $trx->detailTransaksi->sum('total_hpp');
            $labaKotor = $trx->grand_total - $totalHpp;

            $bebanOperasional = $trx->pengeluarans->sum('jumlah');

            return $labaKotor - $bebanOperasional;
        });

        $this->line("   ├─ Jumlah Transaksi: {$jumlahTransaksi}");

        return (float) $laba;
    }

    /**
     * BARU: Hitung modal awal dari tabel pemasukan
     */
    protected function hitungModalDariPemasukan($cutoffDate): float
    {
        // Total saldo awal dari tabel pemasukan
        $saldoAwal = \App\Models\Pemasukan::saldoAwal()
            ->where('tanggal', '<=', $cutoffDate)
            ->sum('jumlah');

        // Pemasukan operasional lainnya sebelum cutoff
        $pemasukanLain = \App\Models\Pemasukan::operasional()
            ->where('tanggal', '<', $cutoffDate)
            ->sum('jumlah');

        $this->line("   ├─ Saldo Awal (dari tabel pemasukan): Rp " . number_format($saldoAwal, 0, ',', '.'));
        $this->line("   ├─ Pemasukan Lain: Rp " . number_format($pemasukanLain, 0, ',', '.'));

        return $saldoAwal + $pemasukanLain;
    }
}
