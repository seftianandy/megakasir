@php
    /**
     * Label Produk untuk etalase toko
     * Ukuran label: ~62mm x 44mm, 3 kolom per baris di kertas A4
     * Tema warna: #017682 (teal)
     */
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label Produk</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 8mm;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt;
            background: #fff;
            color: #0d3d42;
        }

        /* ============================
           GRID LAYOUT
        ============================ */
        table.label-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 3mm;
            table-layout: fixed;
        }
        td.label-cell {
            width: 33.33%;
            vertical-align: top;
        }
        td.label-cell-empty {
            width: 33.33%;
        }

        /* ============================
           LABEL CARD — BASE
        ============================ */
        .label-card {
            border-radius: 3mm;
            min-height: 42mm;
            position: relative;
            overflow: hidden;
            background: #ffffff;
            box-shadow: 0 0 0 1pt #b3dde0;
            display: flex;
            flex-direction: column;
        }

        /* Strip kiri: color-coding tipe produk */
        .label-card::before {
            content: '';
            position: absolute;
            left: 0; top: 0; bottom: 0;
            width: 3mm;
            background: #6db8be; /* teal muda — default */
            border-radius: 3mm 0 0 3mm;
        }
        .label-card.has-diskon::before {
            background: #dc2626;
        }
        .label-card.has-eceran::before {
            background: #017682;
        }
        .label-card.has-diskon.has-eceran::before {
            background: linear-gradient(180deg, #dc2626 50%, #017682 50%);
        }

        /* ============================
           HEADER
        ============================ */
        .label-header {
            background: #017682;
            padding: 1.8mm 2.5mm 1.8mm 5.5mm;
            min-height: 10mm;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .label-nama {
            font-size: 8.5pt;
            font-weight: bold;
            color: #ffffff;
            line-height: 1.25;
            word-break: break-word;
            max-height: 13mm;
            overflow: hidden;
        }
        .label-kode {
            font-size: 5.5pt;
            color: #a8dde1;
            margin-top: 0.8mm;
            letter-spacing: 0.3pt;
        }

        /* ============================
           BODY
        ============================ */
        .label-body {
            padding: 2mm 2.5mm 2mm 5.5mm;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 1.5mm;
        }

        /* Badge tipe penjualan */
        .tipe-badges {
            display: flex;
            gap: 1mm;
            flex-wrap: wrap;
        }
        .badge {
            font-size: 5pt;
            padding: 0.4mm 1.8mm;
            border-radius: 10mm;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3pt;
        }
        .badge-eceran {
            background: #e6f4f5;
            color: #015a64;
            border: 0.5pt solid #6db8be;
        }
        .badge-diskon {
            background: #fee2e2;
            color: #dc2626;
            border: 0.5pt solid #fca5a5;
        }

        /* ============================
           HARGA UTAMA
        ============================ */
        .harga-block {
            display: flex;
            flex-direction: column;
        }
        .harga-label-small {
            font-size: 5.5pt;
            color: #4a9ea6;
            text-transform: uppercase;
            letter-spacing: 0.4pt;
            font-weight: bold;
            margin-bottom: 0.5mm;
        }
        .harga-utama {
            font-size: 13pt;
            font-weight: bold;
            color: #0d3d42;
            line-height: 1;
            letter-spacing: -0.3pt;
        }
        .harga-utama .rp-sign {
            font-size: 8pt;
            font-weight: normal;
            color: #4a9ea6;
            vertical-align: middle;
            margin-right: 0.5mm;
        }
        .harga-utama.ada-diskon {
            font-size: 9pt;
            text-decoration: line-through;
            color: #9db8bb;
            font-weight: normal;
        }
        .harga-diskon-qty {
            font-size: 13pt;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: -0.3pt;
        }
        .harga-diskon-qty .rp-sign {
            font-size: 8pt;
            font-weight: normal;
            color: #ef4444;
        }

        /* ============================
           HARGA ECERAN
        ============================ */
        .eceran-section {
            background: #e6f4f5;
            border: 0.5pt solid #b3dde0;
            border-radius: 1.5mm;
            padding: 1.5mm 2mm;
        }
        .eceran-title {
            font-size: 5.5pt;
            color: #015a64;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3pt;
            margin-bottom: 1mm;
            display: flex;
            align-items: center;
            gap: 0.8mm;
        }
        .eceran-title::before {
            content: '▸';
            font-size: 5pt;
        }
        .eceran-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 6.5pt;
            padding: 0.3mm 0;
            border-bottom: 0.3pt solid #b3dde0;
        }
        .eceran-row:last-of-type {
            border-bottom: none;
        }
        .eceran-satuan {
            color: #017682;
        }
        .eceran-harga {
            font-weight: bold;
            color: #0d3d42;
        }
        .eceran-konversi {
            font-size: 5pt;
            color: #4a9ea6;
            margin-top: 1mm;
            text-align: center;
            font-style: italic;
        }

        /* ============================
           DISKON KUANTITAS
        ============================ */
        .diskon-section {
            background: #fff5f5;
            border: 0.5pt solid #fecaca;
            border-radius: 1.5mm;
            padding: 1.5mm 2mm;
        }
        .diskon-title {
            font-size: 5.5pt;
            color: #dc2626;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3pt;
            margin-bottom: 1mm;
            display: flex;
            align-items: center;
            gap: 0.8mm;
        }
        .diskon-title::before {
            content: '▸';
            font-size: 5pt;
        }
        .diskon-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 6.5pt;
            padding: 0.3mm 0;
            border-bottom: 0.3pt solid #fee2e2;
            color: #0d3d42;
        }
        .diskon-row:last-of-type {
            border-bottom: none;
        }
        .diskon-nilai {
            font-weight: bold;
            color: #dc2626;
        }
        .diskon-more {
            font-size: 5.5pt;
            color: #9ca3af;
            margin-top: 0.5mm;
            text-align: right;
            font-style: italic;
        }

        /* ============================
           FOOTER STRIP
        ============================ */
        .label-footer {
            background: #e6f4f5;
            border-top: 0.5pt solid #b3dde0;
            padding: 1mm 2.5mm 1mm 5.5mm;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .footer-satuan {
            font-size: 5.5pt;
            color: #4a9ea6;
            text-transform: uppercase;
            letter-spacing: 0.3pt;
        }
        .footer-dot {
            width: 1.5mm;
            height: 1.5mm;
            border-radius: 50%;
            background: #6db8be;
        }
    </style>
</head>
<body>
    @php
        $chunkSize = 30;
        $pages = $products->chunk($chunkSize);
    @endphp

    @foreach($pages as $pageIndex => $pageProducts)
        <table class="label-grid">
            @foreach($pageProducts->chunk(3) as $rowProducts)
                <tr>
                    @foreach($rowProducts as $product)
                        @php
                            $product->loadMissing([
                                'satuanProduk',
                                'kategoriProduk',
                                'hargaEceran' => fn($q) => $q->where('is_active', true),
                                'diskonKuantitas' => fn($q) => $q->where('is_active', true)->orderBy('minimal_qty'),
                            ]);

                            $hargaEceranAktif   = $product->hargaEceran->first();
                            $diskonKuantitasList = $product->diskonKuantitas;

                            $hasEceran = $product->has_harga_eceran && $hargaEceranAktif;
                            $hasDiskon = $product->has_diskon_kuantitas && $diskonKuantitasList->isNotEmpty();

                            $cardClass = 'label-card';
                            if ($hasDiskon) $cardClass .= ' has-diskon';
                            if ($hasEceran) $cardClass .= ' has-eceran';
                        @endphp

                        <td class="label-cell">
                            <div class="{{ $cardClass }}">

                                {{-- === HEADER === --}}
                                <div class="label-header">
                                    <div class="label-nama">{{ $product->nama_produk }}</div>
                                    @if($product->kode_produk)
                                        <div class="label-kode">SKU: {{ $product->kode_produk }}</div>
                                    @endif
                                </div>

                                {{-- === BODY === --}}
                                <div class="label-body">

                                    {{-- Badge tipe --}}
                                    @if($hasEceran || $hasDiskon)
                                        <div class="tipe-badges">
                                            @if($hasEceran)
                                                <span class="badge badge-eceran">Eceran</span>
                                            @endif
                                            @if($hasDiskon)
                                                <span class="badge badge-diskon">Diskon Qty</span>
                                            @endif
                                        </div>
                                    @endif

                                    {{-- Harga utama --}}
                                    <div class="harga-block">
                                        @if($hasEceran)
                                            <div class="harga-label-small">Harga / {{ $hargaEceranAktif->satuanPaket->nama_satuan ?? 'Paket' }}</div>
                                            <div class="harga-utama">
                                                <span class="rp-sign">Rp</span>{{ number_format($hargaEceranAktif->harga_paket, 0, ',', '.') }}
                                            </div>
                                        @else
                                            <div class="harga-label-small">Harga / {{ $product->satuanProduk->nama_satuan ?? 'unit' }}</div>
                                            <div class="harga-utama">
                                                <span class="rp-sign">Rp</span>{{ number_format($product->harga_jual, 0, ',', '.') }}
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Eceran detail --}}
                                    @if($hasEceran)
                                        <div class="eceran-section">
                                            <div class="eceran-title">Harga Eceran</div>
                                            <div class="eceran-row">
                                                <span class="eceran-satuan">{{ $hargaEceranAktif->satuanPaket->nama_satuan ?? 'Paket' }}</span>
                                                <span class="eceran-harga">Rp {{ number_format($hargaEceranAktif->harga_paket, 0, ',', '.') }}</span>
                                            </div>
                                            <div class="eceran-row">
                                                <span class="eceran-satuan">{{ $hargaEceranAktif->satuanEceran->nama_satuan ?? 'Pcs' }}</span>
                                                <span class="eceran-harga">Rp {{ number_format($hargaEceranAktif->harga_per_eceran, 0, ',', '.') }}</span>
                                            </div>
                                            <div class="eceran-konversi">
                                                1 {{ $hargaEceranAktif->satuanPaket->nama_satuan ?? 'Paket' }}
                                                = {{ $hargaEceranAktif->jumlah_per_paket }}
                                                {{ $hargaEceranAktif->satuanEceran->nama_satuan ?? 'Pcs' }}
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Diskon kuantitas --}}
                                    @if($hasDiskon)
                                        <div class="diskon-section">
                                            <div class="diskon-title">Diskon Kuantitas</div>
                                            @foreach($diskonKuantitasList->take(3) as $diskon)
                                                <div class="diskon-row">
                                                    <span>
                                                        Beli &ge; {{ $diskon->minimal_qty }}
                                                        @if($diskon->satuan) {{ $diskon->satuan->nama_satuan }} @endif
                                                    </span>
                                                    <span class="diskon-nilai">
                                                        @if($diskon->tipe_diskon === 'persen')
                                                            -{{ number_format($diskon->nilai_diskon, 0) }}%
                                                        @else
                                                            -Rp {{ number_format($diskon->nilai_diskon, 0, ',', '.') }}
                                                        @endif
                                                    </span>
                                                </div>
                                            @endforeach
                                            @if($diskonKuantitasList->count() > 3)
                                                <div class="diskon-more">+{{ $diskonKuantitasList->count() - 3 }} diskon lainnya</div>
                                            @endif
                                        </div>
                                    @endif

                                </div>{{-- /label-body --}}

                                {{-- === FOOTER === --}}
                                <div class="label-footer">
                                    <span class="footer-satuan">
                                        Satuan: {{ $product->satuanProduk->nama_satuan ?? '-' }}
                                    </span>
                                    <div class="footer-dot"></div>
                                </div>

                            </div>{{-- /label-card --}}
                        </td>
                    @endforeach

                    @for($i = $rowProducts->count(); $i < 3; $i++)
                        <td class="label-cell-empty"></td>
                    @endfor
                </tr>
            @endforeach
        </table>

        @if(!$loop->last)
            <div style="page-break-after: always;"></div>
        @endif
    @endforeach
</body>
</html>