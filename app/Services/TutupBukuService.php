<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\JurnalUmum;
use App\Models\TutupBuku;
use App\Models\JurnalDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class TutupBukuService
{
    /**
     * Proses tutup buku bulanan
     */
    public function tutupBulanan(
        string $periode,
        string $tanggalAwal,
        string $tanggalAkhir,
        int $userId,
        ?string $catatan = null
    ): TutupBuku {
        return DB::transaction(function () use ($periode, $tanggalAwal, $tanggalAkhir, $userId, $catatan) {

            // Validasi periode sudah pernah ditutup
            if (TutupBuku::isPeriodeClosed($periode)) {
                throw new \Exception("Periode {$periode} sudah pernah ditutup buku!");
            }

            Log::info("Memulai tutup buku periode: {$periode}");

            // =============================
            // 1️⃣ HITUNG SALDO AKUN (sesuai COA Anda)
            // =============================
            // Pendapatan (kode 401)
            $penjualan = $this->saldoAkunByKode('401', $tanggalAwal, $tanggalAkhir, 'kredit');

            // HPP (kode 502)
            $hpp = $this->saldoAkunByKode('502', $tanggalAwal, $tanggalAkhir, 'debit');

            // Beban Operasional (kode 501)
            $bebanOperasional = $this->saldoAkunByKode('501', $tanggalAwal, $tanggalAkhir, 'debit');

            // Pendapatan lain & Beban lainnya (jika ada, untuk saat ini kosong)
            $bebanLainnya = 0;
            $pendapatanLain = 0;

            // Hitung laba
            $labaKotor = $penjualan - $hpp;
            $labaBersih = $labaKotor + $pendapatanLain - $bebanOperasional - $bebanLainnya;

            Log::info("Hasil perhitungan tutup buku", [
                'penjualan' => $penjualan,
                'hpp' => $hpp,
                'laba_kotor' => $labaKotor,
                'beban_operasional' => $bebanOperasional,
                'beban_lainnya' => $bebanLainnya,
                'pendapatan_lain' => $pendapatanLain,
                'laba_bersih' => $labaBersih,
            ]);

            // =============================
            // 2️⃣ BUAT JURNAL PENUTUP
            // =============================
            $jurnal = $this->buatJurnalPenutup(
                $tanggalAkhir,
                $periode,
                $penjualan,
                $hpp,
                $bebanOperasional,
                $bebanLainnya,
                $pendapatanLain,
                $labaBersih
            );

            // =============================
            // 3️⃣ SIMPAN RIWAYAT TUTUP BUKU
            // =============================
            $tutupBuku = TutupBuku::create([
                'periode' => $periode,
                'tanggal_awal' => $tanggalAwal,
                'tanggal_akhir' => $tanggalAkhir,
                'total_penjualan' => $penjualan,
                'total_hpp' => $hpp,
                'total_beban_operasional' => $bebanOperasional,
                'total_beban_lainnya' => $bebanLainnya,
                'total_pendapatan_lain' => $pendapatanLain,
                'laba_kotor' => $labaKotor,
                'laba_bersih' => $labaBersih,
                'jurnal_umum_id' => $jurnal->id,
                'user_id' => $userId,
                'status' => 'final',
                'catatan' => $catatan,
            ]);

            Log::info("Tutup buku berhasil", ['tutup_buku_id' => $tutupBuku->id]);

            return $tutupBuku;
        });
    }

    /**
     * Buat jurnal penutup
     */
    protected function buatJurnalPenutup(
        string $tanggal,
        string $periode,
        float $penjualan,
        float $hpp,
        float $bebanOperasional,
        float $bebanLainnya,
        float $pendapatanLain,
        float $labaBersih
    ): JurnalUmum {
        $jurnal = JurnalUmum::create([
            'tanggal' => $tanggal,
            'keterangan' => "Jurnal Penutup Periode {$periode}",
            'referensi_tipe' => 'tutup_buku',
            'referensi_id' => null,
        ]);

        $details = [];

        // Get akun-akun yang diperlukan
        $akunPendapatan = $this->getAkunByKode('401'); // Penjualan
        $akunHPP = $this->getAkunByKode('502'); // HPP
        $akunBebanOperasional = $this->getAkunByKode('501'); // Beban Operasional
        $akunLabaDitahan = $this->getAkunByKode('302'); // Laba Ditahan
        $akunModalPemilik = $this->getAkunByKode('301'); // Modal Pemilik (jika perlu)

        // 1. Tutup Pendapatan (Penjualan)
        if ($penjualan > 0) {
            $details[] = [
                'jurnal_umum_id' => $jurnal->id,
                'akun_id' => $akunPendapatan->id,
                'debit' => $penjualan,
                'kredit' => 0,
                'keterangan' => 'Penutupan akun pendapatan',
            ];

            $details[] = [
                'jurnal_umum_id' => $jurnal->id,
                'akun_id' => $akunLabaDitahan->id,
                'debit' => 0,
                'kredit' => $penjualan,
                'keterangan' => 'Penutupan akun pendapatan',
            ];
        }

        // 2. Tutup HPP
        if ($hpp > 0) {
            $details[] = [
                'jurnal_umum_id' => $jurnal->id,
                'akun_id' => $akunLabaDitahan->id,
                'debit' => $hpp,
                'kredit' => 0,
                'keterangan' => 'Penutupan HPP',
            ];

            $details[] = [
                'jurnal_umum_id' => $jurnal->id,
                'akun_id' => $akunHPP->id,
                'debit' => 0,
                'kredit' => $hpp,
                'keterangan' => 'Penutupan HPP',
            ];
        }

        // 3. Tutup Beban Operasional
        if ($bebanOperasional > 0) {
            $details[] = [
                'jurnal_umum_id' => $jurnal->id,
                'akun_id' => $akunLabaDitahan->id,
                'debit' => $bebanOperasional,
                'kredit' => 0,
                'keterangan' => 'Penutupan beban operasional',
            ];

            $details[] = [
                'jurnal_umum_id' => $jurnal->id,
                'akun_id' => $akunBebanOperasional->id,
                'debit' => 0,
                'kredit' => $bebanOperasional,
                'keterangan' => 'Penutupan beban operasional',
            ];
        }

        // 4. Transfer Laba/Rugi ke Modal Pemilik
        // Setelah semua ditutup ke Laba Ditahan, transfer laba bersih ke Modal Pemilik
        if ($labaBersih != 0) {
            if ($labaBersih > 0) {
                // Jika LABA: Laba Ditahan → Modal Pemilik
                $details[] = [
                    'jurnal_umum_id' => $jurnal->id,
                    'akun_id' => $akunLabaDitahan->id,
                    'debit' => $labaBersih,
                    'kredit' => 0,
                    'keterangan' => 'Transfer laba bersih ke modal pemilik',
                ];

                $details[] = [
                    'jurnal_umum_id' => $jurnal->id,
                    'akun_id' => $akunModalPemilik->id,
                    'debit' => 0,
                    'kredit' => $labaBersih,
                    'keterangan' => 'Transfer laba bersih ke modal pemilik',
                ];
            } else {
                // Jika RUGI: Modal Pemilik → Laba Ditahan
                $details[] = [
                    'jurnal_umum_id' => $jurnal->id,
                    'akun_id' => $akunModalPemilik->id,
                    'debit' => abs($labaBersih),
                    'kredit' => 0,
                    'keterangan' => 'Transfer rugi bersih dari modal pemilik',
                ];

                $details[] = [
                    'jurnal_umum_id' => $jurnal->id,
                    'akun_id' => $akunLabaDitahan->id,
                    'debit' => 0,
                    'kredit' => abs($labaBersih),
                    'keterangan' => 'Transfer rugi bersih dari modal pemilik',
                ];
            }
        }

        // Bulk insert details
        if (!empty($details)) {
            JurnalDetail::insert($details);
        }

        return $jurnal;
    }

    /**
     * Hitung saldo akun berdasarkan kode spesifik
     */
    protected function saldoAkunByKode(
        string $kode,
        string $awal,
        string $akhir,
        string $normalBalance = 'debit'
    ): float {
        $query = DB::table('jurnal_details as jd')
            ->join('jurnal_umums as ju', 'ju.id', '=', 'jd.jurnal_umum_id')
            ->join('akuns as a', 'a.id', '=', 'jd.akun_id')
            ->where('a.kode', $kode)
            ->whereBetween('ju.tanggal', [$awal, $akhir])
            // Exclude jurnal tutup buku sebelumnya
            ->where(function($q) {
                $q->where('ju.referensi_tipe', '!=', 'tutup_buku')
                    ->orWhereNull('ju.referensi_tipe');
            });

        if ($normalBalance === 'debit') {
            // Untuk akun debit (beban/biaya), debit menambah
            return abs($query->sum(DB::raw('jd.debit - jd.kredit')));
        } else {
            // Untuk akun kredit (pendapatan), kredit menambah
            return abs($query->sum(DB::raw('jd.kredit - jd.debit')));
        }
    }

    /**
     * Get akun by kode spesifik
     */
    protected function getAkunByKode(string $kode): Akun
    {
        $akun = Akun::where('kode', $kode)->first();

        if (!$akun) {
            throw new \Exception("Akun dengan kode {$kode} tidak ditemukan. Pastikan akun sudah dibuat.");
        }

        return $akun;
    }

    /**
     * Validasi apakah ada transaksi di periode yang akan ditutup
     */
    public function validatePeriode(string $tanggalAwal, string $tanggalAkhir): bool
    {
        $count = DB::table('jurnal_umums as ju')
                    ->whereBetween('ju.tanggal', [$tanggalAwal, $tanggalAkhir])
                    ->where(function($q) {
                        $q->where('ju.referensi_tipe', '!=', 'tutup_buku')
                        ->orWhereNull('ju.referensi_tipe');
                    })
                    ->count();

        return $count > 0;
    }

    /**
     * Get summary untuk preview sebelum tutup buku
     */
    public function getPreview(string $tanggalAwal, string $tanggalAkhir): array
    {
        // Sesuaikan dengan kode akun Anda
        $penjualan = $this->saldoAkunByKode('401', $tanggalAwal, $tanggalAkhir, 'kredit');
        $hpp = $this->saldoAkunByKode('502', $tanggalAwal, $tanggalAkhir, 'debit');
        $bebanOperasional = $this->saldoAkunByKode('501', $tanggalAwal, $tanggalAkhir, 'debit');

        // Untuk sekarang kosong (bisa ditambahkan nanti)
        $bebanLainnya = 0;
        $pendapatanLain = 0;

        $labaKotor = $penjualan - $hpp;
        $labaBersih = $labaKotor + $pendapatanLain - $bebanOperasional - $bebanLainnya;

        return [
            'total_penjualan' => $penjualan,
            'total_hpp' => $hpp,
            'laba_kotor' => $labaKotor,
            'total_beban_operasional' => $bebanOperasional,
            'total_beban_lainnya' => $bebanLainnya,
            'total_pendapatan_lain' => $pendapatanLain,
            'laba_bersih' => $labaBersih,
            'margin_laba_kotor' => $penjualan > 0 ? ($labaKotor / $penjualan) * 100 : 0,
            'margin_laba_bersih' => $penjualan > 0 ? ($labaBersih / $penjualan) * 100 : 0,
        ];
    }

    /**
     * Validasi kelengkapan akun yang diperlukan
     */
    public function validateAkun(): array
    {
        $requiredAkun = [
            '401' => 'Penjualan',
            '501' => 'Beban Operasional',
            '502' => 'Harga Pokok Penjualan',
            '301' => 'Modal Pemilik',
            '302' => 'Laba Ditahan',
        ];

        $missing = [];

        foreach ($requiredAkun as $kode => $nama) {
            if (!Akun::where('kode', $kode)->exists()) {
                $missing[] = "{$kode} - {$nama}";
            }
        }

        return $missing;
    }
}
