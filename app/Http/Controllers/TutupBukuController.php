<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TutupBuku;
use App\Models\PengaturanToko;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class TutupBukuController extends Controller
{
    public function pdf($id)
    {
        $record = TutupBuku::with('user')->findOrFail($id);
        $profil = PengaturanToko::first();

        $pdf = Pdf::loadView('exports.tutup-buku', [
            'profil' => $profil,
            'record' => $record,
        ])->setPaper('a4', 'portrait');

        $fileName = 'Tutup_Buku_' . $record->periode . '.pdf';

        return $pdf->download($fileName);
    }
}
