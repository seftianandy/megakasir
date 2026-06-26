<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\JurnalUmum;
use App\Models\JurnalDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class JurnalService
{
    /**
     * Helper ambil akun berdasarkan kode
     */
    protected function akun(string $kode): Akun
    {
        return Akun::where('kode', $kode)->firstOrFail();
    }

    /**
     * SIMPAN HEADER + DETAIL JURNAL (TRANSAKSI AMAN)
     */
    protected function buatJurnal(
        string $tanggal,
        string $keterangan,
        array $details,
        ?string $refTipe = null,
        ?int $refId = null
    ): JurnalUmum {
        return DB::transaction(function () use (
            $tanggal,
            $keterangan,
            $details,
            $refTipe,
            $refId
        ) {
            $jurnal = JurnalUmum::create([
                'tanggal' => $tanggal,
                'keterangan' => $keterangan,
                'referensi_tipe' => $refTipe,
                'referensi_id' => $refId,
            ]);

            foreach ($details as $detail) {
                JurnalDetail::create([
                    'jurnal_umum_id' => $jurnal->id,
                    'akun_id' => $detail['akun_id'],
                    'debit' => $detail['debit'] ?? 0,
                    'kredit' => $detail['kredit'] ?? 0,
                ]);
            }

            // Tambahkan log setelah jurnal berhasil dibuat
            Log::info('Jurnal dibuat', [
                'jurnal_id'   => $jurnal->id,
                'tanggal'     => $tanggal,
                'keterangan'  => $keterangan,
                'details'     => $details,
                'referensi'   => [
                    'tipe' => $refTipe,
                    'id'   => $refId,
                ],
            ]);

            return $jurnal;
        });
    }

    // ===============================
    // 1️⃣ PEMASUKAN (KAS MASUK) — semua tipe
    // ===============================
    // Setiap pemasukan menambah Kas (Dr 101). Sisi kredit ditentukan oleh
    // tipe pemasukan agar laporan keuangan mengklasifikasikannya dengan benar:
    //   - saldo_awal / modal_tambahan / investasi → Modal Pemilik (301)
    //   - pinjaman                                 → Utang Dagang (201)
    //   - bagi_hasil / pendapatan_lain / lainnya   → Pendapatan Lain-lain (402)
    public function pemasukan($pemasukan)
    {
        // Idempoten: jangan menjurnal pemasukan yang sama dua kali
        if ($this->sudahDijurnal('pemasukan', $pemasukan->id)) {
            return null;
        }

        [$kodeKredit, $keterangan] = $this->klasifikasiPemasukan($pemasukan->tipe_pemasukan);

        return $this->buatJurnal(
            $pemasukan->tanggal,
            $keterangan,
            [
                [
                    'akun_id' => $this->akun('101')->id, // Kas
                    'debit' => $pemasukan->jumlah,
                ],
                [
                    'akun_id' => $this->akun($kodeKredit)->id,
                    'kredit' => $pemasukan->jumlah,
                ],
            ],
            'pemasukan',
            $pemasukan->id
        );
    }

    /**
     * Pemetaan tipe pemasukan → [kode akun kredit, keterangan jurnal].
     */
    protected function klasifikasiPemasukan(?string $tipe): array
    {
        return match ($tipe) {
            'saldo_awal'      => ['301', 'Setoran Modal (Saldo Awal)'],
            'modal_tambahan'  => ['301', 'Setoran Modal Tambahan'],
            'investasi'       => ['301', 'Setoran Modal (Investasi)'],
            'pinjaman'        => ['201', 'Penerimaan Pinjaman'],
            'bagi_hasil'      => ['402', 'Pendapatan Bagi Hasil'],
            'pendapatan_lain' => ['402', 'Pendapatan Lain-lain'],
            default           => ['402', 'Pemasukan Lainnya'],
        };
    }

    /**
     * BC: dipertahankan untuk pemanggil lama. Mendelegasikan ke pemasukan().
     */
    public function modalMasuk($pemasukan)
    {
        return $this->pemasukan($pemasukan);
    }

    // ===============================
    // 1️⃣b JURNAL PEMBUKAAN (OPENING BALANCE)
    // ===============================
    // Mencatat saldo awal pra-sistem dari tabel opening_balances sebagai satu
    // jurnal pembukaan yang seimbang. Dipanggil eksplisit lewat command backfill
    // (bukan event) agar tidak bentrok dengan pemasukan saldo_awal.
    public function jurnalPembukaan($ob)
    {
        if ($this->sudahDijurnal('opening_balance', $ob->id)) {
            return null;
        }

        $details = [];

        $tambah = function (string $kode, float $nilai, bool $debit) use (&$details) {
            if ($nilai == 0.0) {
                return;
            }
            $details[] = [
                'akun_id' => $this->akun($kode)->id,
                ($debit ? 'debit' : 'kredit') => $nilai,
            ];
        };

        // Aset (sisi debit)
        $tambah('101', (float) $ob->kas_awal, true);
        $tambah('102', (float) $ob->piutang_awal, true);
        $tambah('103', (float) $ob->persediaan_awal, true);
        // Kewajiban & Modal (sisi kredit)
        $tambah('201', (float) $ob->utang_awal, false);
        $tambah('301', (float) $ob->modal_awal, false);
        $tambah('302', (float) $ob->laba_ditahan_awal, false);

        if (empty($details)) {
            return null;
        }

        return $this->buatJurnal(
            $ob->tanggal_cutoff,
            'Jurnal Pembukaan (Saldo Awal)',
            $details,
            'opening_balance',
            $ob->id
        );
    }

    // ===============================
    // 2️⃣ PEMBELIAN STOK (CASH)
    // ===============================
    public function pembelianStok($stokMasuk)
    {
        // Idempoten: cegah jurnal ganda untuk stok masuk yang sama
        if ($this->sudahDijurnal('stok_masuk', $stokMasuk->id)) {
            return null;
        }

        $nilai = $stokMasuk->jumlah * $stokMasuk->harga_beli;

        return $this->buatJurnal(
            $stokMasuk->tanggal_masuk,
            'Pembelian Stok',
            [
                [
                    'akun_id' => $this->akun('103')->id, // Persediaan
                    'debit' => $nilai,
                ],
                [
                    'akun_id' => $this->akun('101')->id, // Kas
                    'kredit' => $nilai,
                ],
            ],
            'stok_masuk',
            $stokMasuk->id
        );
    }

    // ===============================
    // 3️⃣ PENJUALAN TUNAI
    // ===============================
    public function penjualanTunai($transaksi)
    {
        // Idempoten: jangan menjurnal transaksi yang sama dua kali
        if ($this->sudahDijurnal('transaksi', $transaksi->id)) {
            return null;
        }

        $totalHpp = $transaksi->detailTransaksi->sum('total_hpp');

        return $this->buatJurnal(
            $transaksi->tanggal_transaksi,
            'Penjualan Tunai',
            [
                // Kas
                [
                    'akun_id' => $this->akun('101')->id,
                    'debit' => $transaksi->grand_total,
                ],
                // Penjualan
                [
                    'akun_id' => $this->akun('401')->id,
                    'kredit' => $transaksi->grand_total,
                ],
                // HPP
                [
                    'akun_id' => $this->akun('502')->id,
                    'debit' => $totalHpp,
                ],
                // Persediaan
                [
                    'akun_id' => $this->akun('103')->id,
                    'kredit' => $totalHpp,
                ],
            ],
            'transaksi',
            $transaksi->id
        );
    }

    // ===============================
    // 3️⃣b PENJUALAN KREDIT (KASBON / CICILAN)
    // ===============================
    // Seluruh nilai penjualan diakui sebagai Piutang Dagang. Penerimaan kas
    // (termasuk uang muka / DP) dicatat terpisah lewat pembayaranKasbon()
    // sehingga tidak terjadi pencatatan ganda atas kas.
    public function penjualanKredit($transaksi)
    {
        // Idempoten: jangan menjurnal transaksi yang sama dua kali
        if ($this->sudahDijurnal('transaksi', $transaksi->id)) {
            return null;
        }

        $totalHpp = $transaksi->detailTransaksi->sum('total_hpp');

        return $this->buatJurnal(
            $transaksi->tanggal_transaksi,
            'Penjualan Kredit (Kasbon/Cicilan)',
            [
                // Piutang Dagang (seluruh nilai penjualan)
                [
                    'akun_id' => $this->akun('102')->id,
                    'debit' => $transaksi->grand_total,
                ],
                // Penjualan
                [
                    'akun_id' => $this->akun('401')->id,
                    'kredit' => $transaksi->grand_total,
                ],
                // HPP
                [
                    'akun_id' => $this->akun('502')->id,
                    'debit' => $totalHpp,
                ],
                // Persediaan
                [
                    'akun_id' => $this->akun('103')->id,
                    'kredit' => $totalHpp,
                ],
            ],
            'transaksi',
            $transaksi->id
        );
    }

    // ===============================
    // 3️⃣c PENERIMAAN PEMBAYARAN KASBON / CICILAN
    // ===============================
    // Setiap penerimaan angsuran (termasuk pembayaran pertama / DP) menambah
    // Kas dan mengurangi Piutang Dagang.
    public function pembayaranKasbon($pembayaran)
    {
        // Idempoten: cegah jurnal ganda untuk pembayaran yang sama
        if ($this->sudahDijurnal('pembayaran_kasbon', $pembayaran->id)) {
            return null;
        }

        return $this->buatJurnal(
            $pembayaran->tanggal_bayar,
            'Penerimaan Pembayaran Kasbon/Cicilan',
            [
                // Kas bertambah
                [
                    'akun_id' => $this->akun('101')->id,
                    'debit' => $pembayaran->jumlah_bayar,
                ],
                // Piutang Dagang berkurang
                [
                    'akun_id' => $this->akun('102')->id,
                    'kredit' => $pembayaran->jumlah_bayar,
                ],
            ],
            'pembayaran_kasbon',
            $pembayaran->id
        );
    }

    /**
     * Cek apakah suatu referensi sudah pernah dijurnal.
     */
    protected function sudahDijurnal(string $refTipe, int $refId): bool
    {
        return JurnalUmum::where('referensi_tipe', $refTipe)
            ->where('referensi_id', $refId)
            ->exists();
    }

    // ===============================
    // 4️⃣ PENGELUARAN OPERASIONAL
    // ===============================
    public function pengeluaranOperasional($pengeluaran)
    {
        // Idempoten: cegah jurnal ganda untuk pengeluaran yang sama
        if ($this->sudahDijurnal('pengeluaran', $pengeluaran->id)) {
            return null;
        }

        return $this->buatJurnal(
            $pengeluaran->tanggal,
            'Pengeluaran Operasional',
            [
                [
                    'akun_id' => $this->akun('501')->id, // Beban Operasional
                    'debit' => $pengeluaran->jumlah,
                ],
                [
                    'akun_id' => $this->akun('101')->id, // Kas
                    'kredit' => $pengeluaran->jumlah,
                ],
            ],
            'pengeluaran',
            $pengeluaran->id
        );
    }
}
