<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Laporan Tutup Buku - {{ $record->periode }}</title>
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
            font-size: 11pt;
            font-weight: bold;
            color: #4472C4;
        }

        /* Info Box */
        .info-box {
            background-color: #f5f5f5;
            padding: 10px;
            margin: 20px 0;
            border-left: 4px solid #4472C4;
        }

        .info-box table {
            width: 100%;
        }

        .info-box td {
            padding: 3px 5px;
        }

        .info-box td:first-child {
            width: 150px;
            font-weight: bold;
        }

        /* Summary Cards */
        .summary-cards {
            display: table;
            width: 100%;
            margin: 20px 0;
            border-spacing: 10px;
        }

        .summary-card {
            display: table-cell;
            width: 25%;
            background-color: #f8f9fa;
            border: 2px solid #dee2e6;
            padding: 10px;
            text-align: center;
            border-radius: 5px;
        }

        .summary-card .label {
            font-size: 9pt;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .summary-card .value {
            font-size: 12pt;
            font-weight: bold;
            color: #000;
        }

        .summary-card .percentage {
            font-size: 8pt;
            color: #888;
            margin-top: 2px;
        }

        .summary-card.blue {
            background-color: #e3f2fd;
            border-color: #2196F3;
        }

        .summary-card.blue .value {
            color: #1565C0;
        }

        .summary-card.orange {
            background-color: #fff3e0;
            border-color: #FF9800;
        }

        .summary-card.orange .value {
            color: #E65100;
        }

        .summary-card.green {
            background-color: #e8f5e9;
            border-color: #4CAF50;
        }

        .summary-card.green .value {
            color: #2E7D32;
        }

        .summary-card.purple {
            background-color: #f3e5f5;
            border-color: #9C27B0;
        }

        .summary-card.purple .value {
            color: #6A1B9A;
        }

        /* Detail Table */
        .detail-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        .detail-table thead {
            background-color: #4472C4;
            color: white;
        }

        .detail-table thead th {
            padding: 10px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #2d5aa8;
        }

        .detail-table tbody td {
            padding: 8px 10px;
            border: 1px solid #ddd;
        }

        .detail-table tbody tr.section-header {
            background-color: #e3f2fd;
            font-weight: bold;
        }

        .detail-table tbody tr.subtotal {
            background-color: #f5f5f5;
            font-weight: bold;
        }

        .detail-table tbody tr.total {
            background-color: #4472C4;
            color: white;
            font-weight: bold;
            font-size: 11pt;
        }

        .detail-table tbody tr.indent td:first-child {
            padding-left: 30px;
        }

        .text-right {
            text-align: right;
        }

        .font-mono {
            font-family: 'Courier New', monospace;
        }

        /* Notes */
        .notes {
            background-color: #fffbea;
            border: 1px solid #ffd700;
            padding: 10px;
            margin: 20px 0;
        }

        .notes .title {
            font-weight: bold;
            margin-bottom: 5px;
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
            <h2>Laporan Tutup Buku</h2>
            <div class="period">Periode: {{ $record->nama_periode }}</div>
        </div>

        {{-- Info Box --}}
        <div class="info-box">
            <table>
                <tr>
                    <td>Periode:</td>
                    <td>{{ $record->nama_periode }}</td>
                    <td>Status:</td>
                    <td>{{ strtoupper($record->status) }}</td>
                </tr>
                <tr>
                    <td>Tanggal:</td>
                    <td>{{ \Carbon\Carbon::parse($record->tanggal_awal)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($record->tanggal_akhir)->format('d/m/Y') }}</td>
                    <td>Dibuat Oleh:</td>
                    <td>{{ $record->user->name ?? '-' }}</td>
                </tr>
            </table>
        </div>

        {{-- Summary Cards --}}
        <div class="summary-cards">
            <div class="summary-card blue">
                <div class="label">Penjualan</div>
                <div class="value">Rp {{ number_format($record->total_penjualan, 0, ',', '.') }}</div>
            </div>
            <div class="summary-card orange">
                <div class="label">HPP</div>
                <div class="value">Rp {{ number_format($record->total_hpp, 0, ',', '.') }}</div>
            </div>
            <div class="summary-card green">
                <div class="label">Laba Kotor</div>
                <div class="value">Rp {{ number_format($record->laba_kotor, 0, ',', '.') }}</div>
                <div class="percentage">{{ number_format($record->margin_laba_kotor, 2) }}%</div>
            </div>
            <div class="summary-card purple">
                <div class="label">Laba Bersih</div>
                <div class="value">Rp {{ number_format($record->laba_bersih, 0, ',', '.') }}</div>
                <div class="percentage">{{ number_format($record->margin_laba_bersih, 2) }}%</div>
            </div>
        </div>

        {{-- Detail Table --}}
        <table class="detail-table">
            <thead>
                <tr>
                    <th style="width: 60%;">Keterangan</th>
                    <th class="text-right" style="width: 40%;">Jumlah (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <tr class="section-header">
                    <td colspan="2">PENDAPATAN</td>
                </tr>
                <tr class="indent">
                    <td>Penjualan</td>
                    <td class="text-right font-mono">{{ number_format($record->total_penjualan, 0, ',', '.') }}</td>
                </tr>
                <tr class="indent">
                    <td>Pendapatan Lain</td>
                    <td class="text-right font-mono">{{ number_format($record->total_pendapatan_lain, 0, ',', '.') }}</td>
                </tr>
                <tr class="subtotal">
                    <td>Total Pendapatan</td>
                    <td class="text-right font-mono">{{ number_format($record->total_penjualan + $record->total_pendapatan_lain, 0, ',', '.') }}</td>
                </tr>

                <tr class="section-header">
                    <td colspan="2">HARGA POKOK PENJUALAN</td>
                </tr>
                <tr class="indent">
                    <td>HPP</td>
                    <td class="text-right font-mono">{{ number_format($record->total_hpp, 0, ',', '.') }}</td>
                </tr>

                <tr class="subtotal" style="background-color: #e8f5e9;">
                    <td>LABA KOTOR</td>
                    <td class="text-right font-mono" style="color: #2E7D32;">{{ number_format($record->laba_kotor, 0, ',', '.') }}</td>
                </tr>

                <tr class="section-header">
                    <td colspan="2">BEBAN OPERASIONAL</td>
                </tr>
                <tr class="indent">
                    <td>Beban Operasional</td>
                    <td class="text-right font-mono">{{ number_format($record->total_beban_operasional, 0, ',', '.') }}</td>
                </tr>
                <tr class="indent">
                    <td>Beban Lainnya</td>
                    <td class="text-right font-mono">{{ number_format($record->total_beban_lainnya, 0, ',', '.') }}</td>
                </tr>
                <tr class="subtotal">
                    <td>Total Beban</td>
                    <td class="text-right font-mono">{{ number_format($record->total_beban_operasional + $record->total_beban_lainnya, 0, ',', '.') }}</td>
                </tr>

                <tr class="total">
                    <td>LABA BERSIH</td>
                    <td class="text-right font-mono">{{ number_format($record->laba_bersih, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Notes --}}
        @if($record->catatan)
            <div class="notes">
                <div class="title">Catatan:</div>
                <div>{{ $record->catatan }}</div>
            </div>
        @endif

        {{-- Footer --}}
        <div class="footer">
            <div class="signature-area">
                <div>{{ $profil->kota ?? 'Kota' }}, {{ \Carbon\Carbon::parse($record->created_at)->format('d F Y') }}</div>
                <div style="margin-top: 5px; font-weight: bold;">Dibuat Oleh:</div>
                <div class="signature-line">
                    {{ $record->user->name ?? 'Admin' }}
                </div>
            </div>
        </div>
    </div>
</body>
</html>
