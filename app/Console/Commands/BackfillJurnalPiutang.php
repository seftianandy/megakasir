<?php

namespace App\Console\Commands;

use App\Models\OpeningBalance;
use App\Models\Pemasukan;
use App\Models\PembayaranKasbon;
use App\Models\Transaksi;
use App\Services\JurnalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillJurnalPiutang extends Command
{
    /**
     * @var string
     */
    protected $signature = 'jurnal:backfill-piutang {--dry-run : Hanya menampilkan jumlah tanpa menyimpan}';

    /**
     * @var string
     */
    protected $description = 'Backfill jurnal yang belum tercatat: penjualan kredit & pembayaran kasbon (Piutang), semua pemasukan, dan jurnal pembukaan (opening balance)';

    public function handle(JurnalService $jurnalService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->info('Backfill jurnal akuntansi (migrasi Neraca ke basis jurnal)');
        if ($dryRun) {
            $this->warn('Mode DRY-RUN: tidak ada data yang disimpan.');
        }
        $this->newLine();

        // 1) Penjualan kredit: transaksi kasbon/cicilan, ATAU transaksi apa pun
        //    yang memiliki riwayat pembayaran kasbon (berarti dulunya kredit).
        $transaksis = Transaksi::query()
            ->where('status_transaksi', '!=', 'batal')
            ->where(function ($q) {
                $q->whereIn('status_pembayaran', ['kasbon', 'cicilan'])
                    ->orWhereHas('pembayaranKasbon');
            })
            ->with('detailTransaksi')
            ->get();

        $jurnalSale = 0;
        $this->info("Memeriksa {$transaksis->count()} transaksi kredit...");

        DB::transaction(function () use ($transaksis, $jurnalService, $dryRun, &$jurnalSale) {
            foreach ($transaksis as $trx) {
                $sudahAda = $trx->jurnal()->exists();
                if ($sudahAda) {
                    continue;
                }

                if (! $dryRun) {
                    $jurnalService->penjualanKredit($trx);
                }
                $jurnalSale++;
            }
        });

        $this->line("   → Jurnal penjualan kredit dibuat: {$jurnalSale}");

        // 2) Pembayaran kasbon (termasuk DP / pembayaran pertama)
        $pembayarans = PembayaranKasbon::query()->get();
        $jurnalBayar = 0;
        $this->info("Memeriksa {$pembayarans->count()} pembayaran kasbon...");

        DB::transaction(function () use ($pembayarans, $jurnalService, $dryRun, &$jurnalBayar) {
            foreach ($pembayarans as $bayar) {
                $sudahAda = DB::table('jurnal_umums')
                    ->where('referensi_tipe', 'pembayaran_kasbon')
                    ->where('referensi_id', $bayar->id)
                    ->exists();
                if ($sudahAda) {
                    continue;
                }

                if (! $dryRun) {
                    $jurnalService->pembayaranKasbon($bayar);
                }
                $jurnalBayar++;
            }
        });

        $this->line("   → Jurnal pembayaran kasbon dibuat: {$jurnalBayar}");

        // 3) Pemasukan (semua tipe) yang belum terjurnal
        $pemasukans = Pemasukan::query()->get();
        $jurnalMasuk = 0;
        $this->info("Memeriksa {$pemasukans->count()} pemasukan...");

        DB::transaction(function () use ($pemasukans, $jurnalService, $dryRun, &$jurnalMasuk) {
            foreach ($pemasukans as $masuk) {
                $sudahAda = DB::table('jurnal_umums')
                    ->where('referensi_tipe', 'pemasukan')
                    ->where('referensi_id', $masuk->id)
                    ->exists();
                if ($sudahAda) {
                    continue;
                }

                if (! $dryRun) {
                    $jurnalService->pemasukan($masuk);
                }
                $jurnalMasuk++;
            }
        });

        $this->line("   → Jurnal pemasukan dibuat: {$jurnalMasuk}");

        // 4) Jurnal pembukaan dari opening_balances
        $this->backfillPembukaan($jurnalService, $dryRun);

        $this->newLine();
        $this->info('Selesai. Jalankan ulang aman (idempoten).');

        return self::SUCCESS;
    }

    /**
     * Backfill jurnal pembukaan dari tabel opening_balances, dengan deteksi
     * potensi pencatatan ganda terhadap pemasukan tipe saldo_awal.
     */
    protected function backfillPembukaan(JurnalService $jurnalService, bool $dryRun): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('opening_balances')) {
            return;
        }

        $obs = OpeningBalance::query()->get();
        if ($obs->isEmpty()) {
            return;
        }

        // Peringatan overlap: bila ada pemasukan saldo_awal DAN opening_balances
        // dengan kas_awal > 0, keduanya bisa mencatat Kas/Modal ganda.
        $adaSaldoAwalPemasukan = Pemasukan::where('tipe_pemasukan', 'saldo_awal')->exists();
        $adaKasAwal = $obs->sum(fn ($ob) => (float) $ob->kas_awal) > 0;

        if ($adaSaldoAwalPemasukan && $adaKasAwal) {
            $this->newLine();
            $this->warn('⚠️  Terdeteksi pemasukan "saldo_awal" DAN opening_balances dengan kas_awal > 0.');
            $this->warn('   Keduanya sama-sama mencatat Kas/Modal awal sehingga berpotensi GANDA.');
            $this->warn('   Pastikan hanya SATU mekanisme saldo awal yang dipakai.');

            if (! $this->confirm('Tetap buat jurnal pembukaan dari opening_balances?', false)) {
                $this->line('   → Jurnal pembukaan dilewati.');
                return;
            }
        }

        $jurnalBuka = 0;
        $this->info("Memeriksa {$obs->count()} opening balance...");

        DB::transaction(function () use ($obs, $jurnalService, $dryRun, &$jurnalBuka) {
            foreach ($obs as $ob) {
                $sudahAda = DB::table('jurnal_umums')
                    ->where('referensi_tipe', 'opening_balance')
                    ->where('referensi_id', $ob->id)
                    ->exists();
                if ($sudahAda) {
                    continue;
                }

                if (! $dryRun) {
                    $jurnalService->jurnalPembukaan($ob);
                }
                $jurnalBuka++;
            }
        });

        $this->line("   → Jurnal pembukaan dibuat: {$jurnalBuka}");
    }
}
