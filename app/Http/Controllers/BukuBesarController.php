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

        $result = app(BukuBesarService::class)->bukuBesarAkun(
            $akun,
            $request->tanggal_awal,
            $request->tanggal_akhir
        );

        $rows = $result['rows'];
        $saldoAwal = $result['saldo_awal'];

        // === SUMMARY (WAJIB DIHITUNG ULANG DI CONTROLLER) ===
        $summary = [
            'saldo_awal' => $saldoAwal,
            'total_debit' => array_sum(array_column($rows, 'debit')),
            'total_kredit' => array_sum(array_column($rows, 'kredit')),
            'saldo_akhir' => empty($rows) ? $saldoAwal : end($rows)['saldo'],
        ];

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
