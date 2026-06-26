<?php

namespace App\Services;

use App\Models\Akun;

class BukuBesarService
{
    /**
     * Ambil buku besar per akun.
     *
     * Mengembalikan saldo awal (akumulasi seluruh transaksi sebelum
     * tanggal awal) beserta daftar mutasi pada periode, di mana kolom
     * saldo merupakan saldo berjalan yang sudah memperhitungkan saldo awal.
     *
     * @return array{saldo_awal: float, rows: array<int, array<string, mixed>>}
     */
    public function bukuBesarAkun(Akun $akun, $tanggalAwal = null, $tanggalAkhir = null): array
    {
        $saldoAwal = $this->saldoAwal($akun, $tanggalAwal);

        $query = $akun->jurnalDetails()
            ->with('jurnal')
            ->orderBy(
                \App\Models\JurnalUmum::select('tanggal')
                    ->whereColumn('jurnal_umums.id', 'jurnal_details.jurnal_umum_id')
            );

        if ($tanggalAwal) {
            $query->whereHas('jurnal', fn ($q) =>
                $q->whereDate('tanggal', '>=', $tanggalAwal)
            );
        }

        if ($tanggalAkhir) {
            $query->whereHas('jurnal', fn ($q) =>
                $q->whereDate('tanggal', '<=', $tanggalAkhir)
            );
        }

        $details = $query->get();

        // Saldo berjalan dimulai dari saldo awal (carry-over periode sebelumnya)
        $saldo = $saldoAwal;
        $rows = [];

        foreach ($details as $detail) {
            $saldo += $this->isSaldoNormalDebit($akun)
                ? $detail->debit - $detail->kredit
                : $detail->kredit - $detail->debit;

            $rows[] = [
                'tanggal' => $detail->jurnal->tanggal,
                'keterangan' => $detail->jurnal->keterangan,
                'debit' => $detail->debit,
                'kredit' => $detail->kredit,
                'saldo' => $saldo,
            ];
        }

        return [
            'saldo_awal' => $saldoAwal,
            'rows' => $rows,
        ];
    }

    /**
     * Hitung saldo awal akun: akumulasi seluruh transaksi sebelum tanggal awal.
     */
    public function saldoAwal(Akun $akun, $tanggalAwal = null): float
    {
        if (! $tanggalAwal) {
            return 0.0;
        }

        $agg = $akun->jurnalDetails()
            ->whereHas('jurnal', fn ($q) =>
                $q->whereDate('tanggal', '<', $tanggalAwal)
            )
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(kredit), 0) as total_kredit')
            ->first();

        $totalDebit = (float) ($agg->total_debit ?? 0);
        $totalKredit = (float) ($agg->total_kredit ?? 0);

        return $this->isSaldoNormalDebit($akun)
            ? $totalDebit - $totalKredit
            : $totalKredit - $totalDebit;
    }

    /**
     * Apakah akun bersaldo normal di sisi debit (aset & beban).
     */
    protected function isSaldoNormalDebit(Akun $akun): bool
    {
        return in_array($akun->tipe, ['aset', 'beban'], true);
    }
}
