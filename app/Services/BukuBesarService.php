<?php

namespace App\Services;

use App\Models\Akun;

class BukuBesarService
{
    /**
     * Ambil buku besar per akun
     */
    public function bukuBesarAkun(Akun $akun, $tanggalAwal = null, $tanggalAkhir = null)
    {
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

        $saldo = 0;
        $rows = [];

        foreach ($details as $detail) {
            if ($akun->tipe === 'aset' || $akun->tipe === 'beban') {
                $saldo += $detail->debit - $detail->kredit;
            } else {
                $saldo += $detail->kredit - $detail->debit;
            }

            $rows[] = [
                'tanggal' => $detail->jurnal->tanggal,
                'keterangan' => $detail->jurnal->keterangan,
                'debit' => $detail->debit,
                'kredit' => $detail->kredit,
                'saldo' => $saldo,
            ];
        }

        return $rows;
    }
}
