<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use App\Models\PengaturanToko;
use App\Services\BukuBesarService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class BukuBesarController extends Controller
{
    public function pdf(Request $request)
    {
        $request->validate([
            'akun_id' => 'required|exists:akuns,id',
            'tanggal_awal' => 'required|date',
            'tanggal_akhir' => 'required|date|after_or_equal:tanggal_awal',
        ]);

        $akun = Akun::findOrFail($request->akun_id);
        $profil = PengaturanToko::first();

        $rows = app(BukuBesarService::class)->bukuBesarAkun(
            $akun,
            $request->tanggal_awal,
            $request->tanggal_akhir
        );

        // === SUMMARY (WAJIB DIHITUNG ULANG DI CONTROLLER) ===
        $summary = [
            'saldo_awal' => 0,
            'total_debit' => 0,
            'total_kredit' => 0,
            'saldo_akhir' => 0,
        ];

        if (!empty($rows)) {
            $summary['saldo_awal'] =
                $rows[0]['saldo'] - $rows[0]['debit'] + $rows[0]['kredit'];

            $summary['total_debit'] = array_sum(array_column($rows, 'debit'));
            $summary['total_kredit'] = array_sum(array_column($rows, 'kredit'));
            $summary['saldo_akhir'] = end($rows)['saldo'];
        }

        $pdf = Pdf::loadView('exports.buku-besar-pdf', [
            'profil' => $profil,
            'akun' => $akun,
            'tanggal_awal' => $request->tanggal_awal,
            'tanggal_akhir' => $request->tanggal_akhir,
            'rows' => $rows,
            'summary' => $summary,
        ])->setPaper('a4', 'portrait');

        $fileName = 'Buku_Besar_' .
            preg_replace('/[^A-Za-z0-9_-]/', '', $akun->kode) . '_' .
            now()->format('YmdHis') . '.pdf';

        return $pdf->download($fileName);
    }
}
