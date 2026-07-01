@php
    /**
     * Label Produk untuk etalase toko
     * Ukuran label: ~46mm x 30mm, 4 kolom per baris di kertas A4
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
            background: #fff;
            color: #000;
        }

        table.label-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 2mm;
            table-layout: fixed;
        }

        td.label-cell {
            width: 25%;
            border: 1px solid #333;
            vertical-align: top;
        }

        td.label-cell-empty {
            width: 25%;
        }

        .label-card {
            min-height: 30mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #fff;
        }

        /* =========================
        HEADER
        ========================= */

        .label-header {
            padding: 2mm 2.5mm;
            border-bottom: 1px solid #ccc;
            background: #fff;
        }

        .label-card.has-diskon .label-header {
            background: #FFD500;
        }

        .harga-label {
            font-size: 5.5pt;
            text-transform: uppercase;
            color: #444;
            margin-bottom: 0.8mm;
            font-weight: bold;
        }

        .harga-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1.5mm;
        }

        .harga-normal {
            font-size: 6.5pt;
            color: #444;
            text-decoration: line-through;
            line-height: 1.2;
            margin-top: 1mm;
        }

        .harga-promo {
            text-align: right;
            line-height: 1;
        }

        .harga-promo .rp {
            font-size: 7.5pt;
            font-weight: normal;
        }

        .harga-promo .nominal {
            font-size: 17pt;
            font-weight: bold;
        }

        .harga-normal-no-diskon {
            font-size: 19pt;
            font-weight: bold;
            line-height: 1;
            text-align: right;
        }

        .harga-normal-no-diskon .rp {
            font-size: 7.5pt;
            font-weight: normal;
        }

        /* =========================
        BODY
        ========================= */

        .label-body {
            padding: 2mm 2.5mm 2.5mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex: 1;
            gap: 1.5mm;
        }

        .label-nama {
            font-size: 8pt;
            font-weight: bold;
            line-height: 1.3;
        }

        .label-satuan {
            font-size: 6pt;
            color: #555;
            margin-top: 0.8mm;
        }

        .label-eceran {
            font-size: 6pt;
            color: #555;
            margin-top: 0.8mm;
            line-height: 1.3;
        }

        /* Badge promo */
        .promo-badge {
            display: inline-block;
            margin-top: 1.2mm;
            padding: 0.6mm 1.6mm;
            border: 1px solid #d40000;
            color: #d40000;
            font-size: 5.5pt;
            font-weight: bold;
            border-radius: 2mm;
        }
    </style>
</head>
<body>
    @php
        $pages = $products->chunk(32);
    @endphp

    @foreach($pages as $pageProducts)
        <table class="label-grid">
            @foreach($pageProducts->chunk(4) as $rowProducts)
                <tr>
                    @foreach($rowProducts as $product)
                        @php
                            $product->loadMissing([
                                'satuanProduk',
                                'hargaEceran'    => fn($q) => $q->where('is_active', true)->with(['satuanPaket', 'satuanEceran']),
                                'diskonKuantitas'=> fn($q) => $q->where('is_active', true)->orderBy('minimal_qty'),
                            ]);

                            $hargaEceranAktif    = $product->hargaEceran->first();
                            $diskonKuantitasList = $product->diskonKuantitas;

                            $hasEceran = $product->has_harga_eceran && $hargaEceranAktif;
                            $hasDiskon = $product->has_diskon_kuantitas && $diskonKuantitasList->isNotEmpty();

                            // Tentukan harga & satuan yang ditampilkan
                            if ($hasEceran) {
                                $tampilHarga  = $hargaEceranAktif->harga_paket;
                                $tampilSatuan = $hargaEceranAktif->satuanPaket->nama_satuan ?? 'Paket';
                            } else {
                                $tampilHarga  = $product->harga_jual;
                                $tampilSatuan = $product->satuanProduk->nama_satuan ?? 'unit';
                            }
                        @endphp

                        <td class="label-cell">
                            <div class="label-card {{ $hasDiskon ? 'has-diskon' : '' }}">

                                {{-- HEADER --}}
                                <div class="label-header">

                                    <div class="harga-label">
                                        Harga / {{ $tampilSatuan }}
                                    </div>

                                    @if($hasDiskon)

                                        @php
                                            $diskonPertama = $diskonKuantitasList->first();

                                            if ($diskonPertama->tipe_diskon === 'persen') {
                                                $hargaSetelahDiskon =
                                                    $tampilHarga -
                                                    ($tampilHarga * $diskonPertama->nilai_diskon / 100);
                                            } else {
                                                $hargaSetelahDiskon =
                                                    $tampilHarga - $diskonPertama->nilai_diskon;
                                            }
                                        @endphp

                                        <div class="harga-wrapper">

                                            {{-- Harga asli --}}
                                            <div class="harga-normal">
                                                Rp {{ number_format($tampilHarga, 0, ',', '.') }}
                                            </div>

                                            {{-- Harga promo --}}
                                            <div class="harga-promo">
                                                <div>
                                                    <span class="rp">Rp </span>
                                                    <span class="nominal">
                                                        {{ number_format($hargaSetelahDiskon, 0, ',', '.') }}
                                                    </span>
                                                </div>
                                            </div>

                                        </div>

                                    @else

                                        <div class="harga-normal-no-diskon">
                                            <span class="rp">Rp </span>
                                            {{ number_format($tampilHarga, 0, ',', '.') }}
                                        </div>

                                    @endif

                                </div>

                                {{-- BODY --}}
                                <div class="label-body">

                                    <div>
                                        <div class="label-nama">
                                            {{ $product->nama_produk }}
                                        </div>

                                        <div class="label-satuan">
                                            {{ strtoupper($tampilSatuan) }}
                                        </div>

                                        @if($hasEceran)
                                            <div class="label-eceran">
                                                Eceran :<br>
                                                ({{ $hargaEceranAktif->satuanEceran->nama_satuan ?? 'pcs' }}) : Rp {{ number_format($hargaEceranAktif->harga_per_eceran, 0, ',', '.') }}
                                            </div>
                                        @endif

                                        <!-- @if($hasDiskon)
                                            <div class="promo-badge">
                                                HEMAT
                                                @if($diskonPertama->tipe_diskon === 'persen')
                                                    {{ number_format($diskonPertama->nilai_diskon, 0) }}%
                                                @else
                                                    Rp {{ number_format($diskonPertama->nilai_diskon, 0, ',', '.') }}
                                                @endif
                                            </div>
                                        @endif -->
                                    </div>

                                </div>

                            </div>
                        </td>
                    @endforeach

                    @for($i = $rowProducts->count(); $i < 4; $i++)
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
