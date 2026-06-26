<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Buku Besar - {{ $akun->kode }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.4;
            color: #000;
        }

        .container {
            padding: 20px;
        }

        /* Header / Kop Surat */
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #000;
            padding-bottom: 10px;
        }

        .header h1 {
            font-size: 18pt;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .header .address {
            font-size: 10pt;
            margin-bottom: 3px;
        }

        .header .contact {
            font-size: 10pt;
        }

        /* Judul Laporan */
        .report-title {
            text-align: center;
            margin: 20px 0;
        }

        .report-title h2 {
            font-size: 14pt;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .report-title .period {
            font-size: 10pt;
            font-style: italic;
        }

        /* Info Akun */
        .account-info {
            margin: 20px 0;
            background-color: #f5f5f5;
            padding: 10px;
            border-left: 4px solid #4472C4;
        }

        .account-info table {
            width: 100%;
        }

        .account-info td {
            padding: 3px 0;
        }

        .account-info td:first-child {
            width: 120px;
            font-weight: bold;
        }

        /* Tabel Data */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        .data-table thead {
            background-color: #4472C4;
            color: white;
        }

        .data-table thead th {
            padding: 10px 8px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #2d5aa8;
        }

        .data-table thead th.text-right {
            text-align: right;
        }

        .data-table tbody td {
            padding: 8px;
            border: 1px solid #ddd;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .data-table tbody tr:hover {
            background-color: #f0f0f0;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .font-mono {
            font-family: 'Courier New', monospace;
        }

        /* Summary */
        .summary {
            margin-top: 20px;
            background-color: #f5f5f5;
            padding: 15px;
            border: 2px solid #4472C4;
        }

        .summary table {
            width: 100%;
        }

        .summary td {
            padding: 5px 10px;
            font-size: 11pt;
        }

        .summary td:first-child {
            width: 70%;
            text-align: right;
            font-weight: bold;
        }

        .summary td:last-child {
            text-align: right;
            font-family: 'Courier New', monospace;
        }

        .summary-row {
            border-bottom: 1px solid #ddd;
        }

        .summary-total {
            background-color: #4472C4;
            color: white;
            font-weight: bold;
        }

        /* Footer */
        .footer {
            margin-top: 40px;
            text-align: right;
        }

        .footer .signature-area {
            display: inline-block;
            text-align: center;
            margin-top: 10px;
        }

        .footer .signature-line {
            margin-top: 60px;
            border-top: 1px solid #000;
            padding-top: 5px;
            width: 200px;
        }

        /* Page Break */
        .page-break {
            page-break-after: always;
        }

        /* Debit/Kredit Colors */
        .debit-amount {
            color: #28a745;
            font-weight: bold;
        }

        .kredit-amount {
            color: #dc3545;
            font-weight: bold;
        }

        .saldo-amount {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        {{-- Header / Kop --}}
        <div class="header">
            <h1>{{ strtoupper($profil->nama_perusahaan ?? 'NAMA PERUSAHAAN') }}</h1>
            <div class="address">{{ $profil->alamat ?? 'Alamat Perusahaan' }}</div>
            <div class="contact">
                {{ $profil->email ?? 'Email' }} | Telp: {{ $profil->no_telepon ?? '-' }}
            </div>
        </div>

        {{-- Judul Laporan --}}
        <div class="report-title">
            <h2>Buku Besar</h2>
            <div class="period">
                Per Tanggal: {{ \Carbon\Carbon::parse($tanggal_awal)->format('d F Y') }}
                s/d {{ \Carbon\Carbon::parse($tanggal_akhir)->format('d F Y') }}
            </div>
        </div>

        {{-- Info Akun --}}
        <div class="account-info">
            <table>
                <tr>
                    <td>Kode Akun:</td>
                    <td>{{ $akun->kode }}</td>
                </tr>
                <tr>
                    <td>Nama Akun:</td>
                    <td>{{ $akun->nama }}</td>
                </tr>
                <tr>
                    <td>Tipe Akun:</td>
                    <td>{{ ucfirst($akun->tipe) }}</td>
                </tr>
            </table>
        </div>

        {{-- Tabel Data --}}
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 12%;">Tanggal</th>
                    <th style="width: 40%;">Keterangan</th>
                    <th class="text-right" style="width: 16%;">Debit (Rp)</th>
                    <th class="text-right" style="width: 16%;">Kredit (Rp)</th>
                    <th class="text-right" style="width: 16%;">Saldo (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="2" style="font-style: italic; color: #555;">Saldo Awal</td>
                    <td class="text-right">-</td>
                    <td class="text-right">-</td>
                    <td class="text-right font-mono saldo-amount">
                        {{ number_format($summary['saldo_awal'], 0, ',', '.') }}
                    </td>
                </tr>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($row['tanggal'])->format('d/m/Y') }}</td>
                        <td>{{ $row['keterangan'] }}</td>
                        <td class="text-right font-mono">
                            @if($row['debit'] > 0)
                                <span class="debit-amount">{{ number_format($row['debit'], 0, ',', '.') }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-right font-mono">
                            @if($row['kredit'] > 0)
                                <span class="kredit-amount">{{ number_format($row['kredit'], 0, ',', '.') }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-right font-mono saldo-amount">
                            {{ number_format($row['saldo'], 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Summary --}}
        <div class="summary">
            <table>
                <tr class="summary-row">
                    <td>Saldo Awal:</td>
                    <td>Rp {{ number_format($summary['saldo_awal'], 0, ',', '.') }}</td>
                </tr>
                <tr class="summary-row">
                    <td>Total Debit:</td>
                    <td class="debit-amount">Rp {{ number_format($summary['total_debit'], 0, ',', '.') }}</td>
                </tr>
                <tr class="summary-row">
                    <td>Total Kredit:</td>
                    <td class="kredit-amount">Rp {{ number_format($summary['total_kredit'], 0, ',', '.') }}</td>
                </tr>
                <tr class="summary-total">
                    <td>Saldo Akhir:</td>
                    <td>Rp {{ number_format($summary['saldo_akhir'], 0, ',', '.') }}</td>
                </tr>
            </table>
        </div>

        {{-- Footer --}}
        <div class="footer">
            <div class="signature-area">
                <div>{{ $profil->kota ?? 'Kota' }}, {{ \Carbon\Carbon::now()->format('d F Y') }}</div>
                <div style="margin-top: 5px; font-weight: bold;">Dibuat Oleh:</div>
                <div class="signature-line">
                    {{ auth()->user()->name ?? 'Admin' }}
                </div>
            </div>
        </div>
    </div>
</body>
</html>
