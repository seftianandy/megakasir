@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $ldMurniAwal = $awal['laba_ditahan'] - $awal['laba_berjalan'];
    $ldMurniAkhir = $akhir['laba_ditahan'] - $akhir['laba_berjalan'];
    $lblMulai = \Carbon\Carbon::parse($tanggal_mulai)->format('d/m/Y');
    $lblAkhir = \Carbon\Carbon::parse($tanggal_akhir)->format('d/m/Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Neraca</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 11px; color: #1f2937; }
        .center { text-align: center; }
        .right { text-align: right; }
        .kop h1 { font-size: 16px; margin: 0; text-transform: uppercase; }
        .kop p { margin: 2px 0; font-size: 10px; }
        .kop .judul { font-size: 13px; font-weight: bold; margin-top: 6px; }
        .kop .periode { font-size: 10px; font-style: italic; }
        hr { border: none; border-top: 1px solid #333; margin: 8px 0 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 4px 6px; }
        thead th { background: #4472C4; color: #fff; font-size: 11px; }
        .seksi td { background: #DDEBF7; font-weight: bold; }
        .indent { padding-left: 20px; }
        .subtotal td { background: #E7E6E6; font-weight: bold; }
        .total td { background: #70AD47; color: #fff; font-weight: bold; font-size: 12px; }
        .status { margin-top: 14px; text-align: center; font-weight: bold; padding: 6px;
                  border-radius: 4px; }
        .balance { background: #C6EFCE; color: #00B050; }
        .nonbalance { background: #FFC7CE; color: #FF0000; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="kop center">
        <h1>{{ $toko->nama_toko ?? 'NAMA TOKO' }}</h1>
        <p>{{ trim(($toko->alamat ?? '') . ' | Telp: ' . ($toko->telepon ?? '') . ' | ' . ($toko->email ?? ''), ' |') }}</p>
        <p class="judul">LAPORAN NERACA (NERACA KOMPARATIF)</p>
        <p class="periode">
            Periode: {{ \Carbon\Carbon::parse($tanggal_mulai)->format('d F Y') }}
            s/d {{ \Carbon\Carbon::parse($tanggal_akhir)->format('d F Y') }}
        </p>
    </div>
    <hr>

    <table>
        <thead>
            <tr>
                <th style="text-align:left;">URAIAN</th>
                <th class="right">Per {{ $lblMulai }}</th>
                <th class="right">Per {{ $lblAkhir }}</th>
            </tr>
        </thead>
        <tbody>
            {{-- ASET --}}
            <tr class="seksi"><td colspan="3">ASET</td></tr>
            <tr><td colspan="3"><strong>Aset Lancar</strong></td></tr>
            <tr><td class="indent">Kas</td><td class="right">{{ $rp($awal['kas']) }}</td><td class="right">{{ $rp($akhir['kas']) }}</td></tr>
            <tr><td class="indent">Piutang Dagang</td><td class="right">{{ $rp($awal['piutang']) }}</td><td class="right">{{ $rp($akhir['piutang']) }}</td></tr>
            <tr><td class="indent">Persediaan Barang</td><td class="right">{{ $rp($awal['persediaan_barang']) }}</td><td class="right">{{ $rp($akhir['persediaan_barang']) }}</td></tr>
            <tr class="subtotal"><td>Total Aset Lancar</td><td class="right">{{ $rp($awal['total_aktiva_lancar']) }}</td><td class="right">{{ $rp($akhir['total_aktiva_lancar']) }}</td></tr>
            <tr><td colspan="3"><strong>Aset Tetap</strong></td></tr>
            <tr><td class="indent">Peralatan & Aset Tetap</td><td class="right">{{ $rp($awal['aktiva_tetap']) }}</td><td class="right">{{ $rp($akhir['aktiva_tetap']) }}</td></tr>
            <tr class="total"><td>TOTAL ASET</td><td class="right">{{ $rp($awal['total_aktiva']) }}</td><td class="right">{{ $rp($akhir['total_aktiva']) }}</td></tr>

            <tr><td colspan="3" style="height:8px;"></td></tr>

            {{-- LIABILITAS & EKUITAS --}}
            <tr class="seksi"><td colspan="3">LIABILITAS & EKUITAS</td></tr>
            <tr><td colspan="3"><strong>Liabilitas</strong></td></tr>
            <tr><td class="indent">Utang Dagang</td><td class="right">{{ $rp($awal['utang']) }}</td><td class="right">{{ $rp($akhir['utang']) }}</td></tr>
            <tr class="subtotal"><td>Total Liabilitas</td><td class="right">{{ $rp($awal['total_kewajiban']) }}</td><td class="right">{{ $rp($akhir['total_kewajiban']) }}</td></tr>
            <tr><td colspan="3"><strong>Ekuitas</strong></td></tr>
            <tr><td class="indent">Modal Pemilik</td><td class="right">{{ $rp($awal['modal_awal']) }}</td><td class="right">{{ $rp($akhir['modal_awal']) }}</td></tr>
            <tr><td class="indent">Laba Ditahan</td><td class="right">{{ $rp($ldMurniAwal) }}</td><td class="right">{{ $rp($ldMurniAkhir) }}</td></tr>
            <tr><td class="indent">Laba Tahun Berjalan</td><td class="right">{{ $rp($awal['laba_berjalan']) }}</td><td class="right">{{ $rp($akhir['laba_berjalan']) }}</td></tr>
            @if($awal['penarikan_modal'] > 0 || $akhir['penarikan_modal'] > 0)
                <tr><td class="indent">Penarikan Modal</td><td class="right">-{{ $rp($awal['penarikan_modal']) }}</td><td class="right">-{{ $rp($akhir['penarikan_modal']) }}</td></tr>
            @endif
            <tr class="subtotal"><td>Total Ekuitas</td><td class="right">{{ $rp($awal['total_modal']) }}</td><td class="right">{{ $rp($akhir['total_modal']) }}</td></tr>
            <tr class="total"><td>TOTAL LIABILITAS & EKUITAS</td><td class="right">{{ $rp($awal['total_passiva']) }}</td><td class="right">{{ $rp($akhir['total_passiva']) }}</td></tr>
        </tbody>
    </table>

    @if($neraca_balance)
        <div class="status balance">STATUS: NERACA SEIMBANG (BALANCE)</div>
    @else
        <div class="status nonbalance">
            STATUS: NERACA TIDAK SEIMBANG — Selisih {{ $rp(abs($selisih)) }}
        </div>
    @endif
</body>
</html>
