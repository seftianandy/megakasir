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
    // 1️⃣ MODAL MASUK
    // ===============================
    public function modalMasuk($pemasukan)
    {
        return $this->buatJurnal(
            $pemasukan->tanggal,
            'Setoran Modal',
            [
                [
                    'akun_id' => $this->akun('101')->id, // Kas
                    'debit' => $pemasukan->jumlah,
                ],
                [
                    'akun_id' => $this->akun('301')->id, // Modal
                    'kredit' => $pemasukan->jumlah,
                ],
            ],
            'pemasukan',
            $pemasukan->id
        );
    }

    // ===============================
    // 2️⃣ PEMBELIAN STOK (CASH)
    // ===============================
    public function pembelianStok($stokMasuk)
    {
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
    // 4️⃣ PENGELUARAN OPERASIONAL
    // ===============================
    public function pengeluaranOperasional($pengeluaran)
    {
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
