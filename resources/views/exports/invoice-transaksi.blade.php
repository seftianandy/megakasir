<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice - {{ $transaksi->nota_transaksi }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Arial', sans-serif;
            font-size: 11pt;
            color: #333;
        }
        .invoice-container {
            padding: 30px;
            position: relative;
        }
        .header {
            border-bottom: 3px solid #2673A7;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header-content {
            display: table;
            width: 100%;
        }
        .header-left {
            display: table-cell;
            width: 60%;
            vertical-align: top;
        }
        .header-right {
            display: table-cell;
            width: 40%;
            text-align: right;
            vertical-align: top;
        }
        .company-name {
            font-size: 24pt;
            font-weight: bold;
            color: #2673A7;
            margin-bottom: 5px;
        }
        .company-info {
            font-size: 10pt;
            color: #666;
            line-height: 1.5;
        }
        .invoice-title {
            font-size: 28pt;
            font-weight: bold;
            color: #2673A7;
            margin-bottom: 10px;
        }
        .invoice-number {
            font-size: 12pt;
            color: #666;
        }
        .info-section {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        .info-left, .info-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .info-box {
            background-color: #f8fafc;
            padding: 15px;
            border-radius: 5px;
        }
        .info-title {
            font-weight: bold;
            font-size: 11pt;
            margin-bottom: 10px;
            color: #2673A7;
        }
        .info-row {
            margin-bottom: 5px;
            line-height: 1.6;
        }
        .info-label {
            color: #666;
            display: inline-block;
            width: 120px;
        }
        .info-value {
            font-weight: 500;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 9pt;
            font-weight: bold;
        }
        .status-lunas {
            background-color: rgba(22, 101, 52, 0.85);
        }
        .status-kasbon {
            background-color: rgba(245, 158, 11, 0.85);
        }
        .status-cicilan {
            background-color: rgba(234, 88, 12, 0.85);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table thead {
            background-color: #2673A7;
            color: white;
        }
        table th {
            padding: 12px 8px;
            text-align: left;
            font-weight: 600;
            font-size: 10pt;
        }
        table th.text-center { text-align: center; }
        table th.text-right { text-align: right; }
        table tbody tr {
            border-bottom: 1px solid #e5e7eb;
        }
        table tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }
        table td {
            padding: 10px 8px;
            font-size: 10pt;
        }
        table td.text-center { text-align: center; }
        table td.text-right { text-align: right; }
        .product-name {
            font-weight: 500;
        }
        .product-code {
            font-size: 9pt;
            color: #666;
        }
        .summary-table {
            width: 350px;
            margin-left: auto;
            margin-top: 20px;
        }
        .summary-table td {
            padding: 8px;
            border: none;
        }
        .summary-label {
            color: #666;
        }
        .summary-value {
            text-align: right;
            font-weight: 500;
        }
        .summary-discount {
            color: #dc2626;
        }
        .summary-tax {
            color: #16a34a;
        }
        .summary-total {
            border-top: 2px solid #2673A7;
            font-size: 14pt;
            font-weight: bold;
        }
        .summary-total td {
            padding-top: 12px;
        }
        .summary-total .summary-value {
            color: #2673A7;
        }
        .payment-info {
            background-color: #f8fafc;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            border-left: 4px solid #2673A7;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
            font-size: 9pt;
            color: #666;
            text-align: center;
        }
        .notes {
            margin-top: 20px;
            padding: 15px;
            background-color: #fff7ed;
            border-left: 4px solid #f59e0b;
            border-radius: 5px;
        }
        .notes-title {
            font-weight: bold;
            margin-bottom: 5px;
            color: #92400e;
        }
        .notes-content {
            font-size: 9pt;
            line-height: 1.6;
            color: #78350f;
        }
        .status-ribbon {
            position: absolute;
            top: 30px;
            right: -60px;
            width: 200px;
            text-align: center;
            color: white;
            font-size: 14pt;
            padding: 13px 0;
            transform: rotate(45deg);
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
            text-shadow: 0 1px 2px rgba(0,0,0,0.3);
            z-index: 20;
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <div class="status-ribbon status-{{ $transaksi->status_pembayaran }}">
            <strong>{{ strtoupper($transaksi->status_pembayaran) }}</strong>
        </div>

        {{-- Header --}}
        <div class="header">
            <div class="header-content">
                <div class="header-left">
                    <div class="company-name">{{ strtoupper($toko->nama_toko) }}</div>
                    <div class="company-info">
                        {{ $toko->alamat }}<br>
                        Telp : {{ $toko->telepon }}<br>
                        Email : {{ $toko->email ?? '-' }}
                    </div>
                    <p style="margin-top: 10px; font-size: 10pt; color: #666;">
                        <span style="font-weight: bold;">Invoice #{{ $transaksi->nota_transaksi }}</span> <br>
                        Transksi ini dicetak pada {{ now()->format('d M Y H:i') }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Info Section --}}
        <div class="info-section">
            <div class="info-left">
                <div class="info-box">
                    <div class="info-title">INFORMASI PELANGGAN</div>
                    <div class="info-row">
                        <span class="info-label">Nama :</span>
                        <span class="info-value">{{ $transaksi->pelanggan->nama_pelanggan ?? 'Umum' }}</span>
                    </div>
                    @if($transaksi->pelanggan)
                        <div class="info-row">
                            <span class="info-label">Telepon :</span>
                            <span class="info-value">{{ $transaksi->pelanggan->telepon ?? '-' }}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Alamat :</span>
                            <span class="info-value">{{ $transaksi->pelanggan->alamat ?? '-' }}</span>
                        </div>
                    @endif
                </div>
            </div>
            <div class="info-right">
                <div class="info-box">
                    <div class="info-title">DETAIL TRANSAKSI</div>
                    <div class="info-row">
                        <span class="info-label">Tanggal :</span>
                        <span class="info-value">{{ \Carbon\Carbon::parse($transaksi->tanggal_transaksi)->format('d M Y H:i') }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Kasir :</span>
                        <span class="info-value">{{ $transaksi->user->name }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Shift :</span>
                        <span class="info-value">{{ $transaksi->shiftKerja->nama_shift ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Items Table --}}
        <table>
            <thead>
                <tr>
                    <th style="width: 5%">#</th>
                    <th style="width: 35%">Produk</th>
                    <th class="text-right" style="width: 15%">Harga Satuan</th>
                    <th class="text-center" style="width: 10%">Qty</th>
                    <th class="text-right" style="width: 15%">Subtotal</th>
                    <th class="text-right" style="width: 10%">Diskon</th>
                    <th class="text-right" style="width: 15%">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transaksi->detailTransaksi as $i => $item)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td>
                            <div class="product-name">{{ $item->nama_produk }}</div>
                            <div class="product-code">{{ $item->kode_produk }}</div>
                        </td>
                        <td class="text-right">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                        <td class="text-center">{{ $item->jumlah }} {{ $item->nama_satuan }}</td>
                        <td class="text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        <td class="text-right">
                            @if($item->total_diskon > 0)
                                -Rp {{ number_format($item->total_diskon, 0, ',', '.') }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-right"><strong>Rp {{ number_format($item->total_akhir, 0, ',', '.') }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Summary --}}
        <table class="summary-table">
            <tr>
                <td class="summary-label">Subtotal:</td>
                <td class="summary-value">Rp {{ number_format($transaksi->subtotal, 0, ',', '.') }}</td>
            </tr>
            @if($transaksi->total_diskon_produk > 0)
                <tr>
                    <td class="summary-label">Diskon Produk:</td>
                    <td class="summary-value summary-discount">-Rp {{ number_format($transaksi->total_diskon_produk, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if($transaksi->total_diskon_kode > 0)
                <tr>
                    <td class="summary-label">
                        Diskon Kode @if($transaksi->kodeDiskon)({{ $transaksi->kodeDiskon->kode }})@endif:
                    </td>
                    <td class="summary-value summary-discount">-Rp {{ number_format($transaksi->total_diskon_kode, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if($transaksi->total_diskon > 0)
                <tr style="border-top: 1px solid #e5e7eb;">
                    <td class="summary-label"><strong>Total Diskon:</strong></td>
                    <td class="summary-value summary-discount"><strong>-Rp {{ number_format($transaksi->total_diskon, 0, ',', '.') }}</strong></td>
                </tr>
            @endif
            @if($transaksi->nilai_pajak > 0)
                <tr>
                    <td class="summary-label">PPN {{ $transaksi->pajakPpn ? $transaksi->pajakPpn->persen : 11 }}%:</td>
                    <td class="summary-value summary-tax">+Rp {{ number_format($transaksi->nilai_pajak, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr class="summary-total">
                <td>GRAND TOTAL:</td>
                <td class="summary-value">Rp {{ number_format($transaksi->grand_total, 0, ',', '.') }}</td>
            </tr>
        </table>

        {{-- Payment Info --}}
        <div class="payment-info">
            <table style="width: 100%; margin: 0;">
                <tr>
                    <td style="width: 50%; padding: 5px;">
                        <strong>Metode Pembayaran:</strong><br>
                        {{ $transaksi->metodePembayaran->nama_metode ?? '-' }}
                    </td>
                    <td style="width: 50%; padding: 5px; text-align: right;">
                        <strong>Uang Dibayarkan:</strong> Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}<br>
                        @if($transaksi->status_pembayaran === 'lunas')
                            <strong>Kembalian:</strong> <span style="color: #16a34a;">Rp {{ number_format($transaksi->kembalian, 0, ',', '.') }}</span>
                        @else
                            <strong>Kurang Pembayaran:</strong> <span style="color: #dc2626;">Rp {{ number_format($transaksi->sisa_pembayaran, 0, ',', '.') }}</span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        {{-- Notes --}}
        <div class="notes">
            <div class="notes-title">Catatan:</div>
            <div class="notes-content">
                • Barang yang sudah dibeli tidak dapat dikembalikan.<br>
                • Simpan invoice ini sebagai bukti pembelian yang sah.<br>
                @if(in_array($transaksi->status_pembayaran, ['kasbon', 'cicilan']))
                    • <strong>Harap segera melunasi kurang pembayaran sebesar Rp {{ number_format($transaksi->sisa_pembayaran, 0, ',', '.') }}</strong>
                @endif
            </div>
        </div>

        {{-- Footer --}}
        <div class="footer">
            <p>Terima kasih atas kepercayaan Anda berbelanja di {{ $toko->nama_toko }}</p>
            <p style="margin-top: 5px;">Dicetak pada: {{ now()->format('d M Y H:i') }}</p>
        </div>
    </div>
</body>
</html>
