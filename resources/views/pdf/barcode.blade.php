@php
    use Milon\Barcode\Facades\DNS1DFacade;

    // Filter hanya produk yang memiliki barcode
    $productsWithBarcode = $products->filter(function($product) {
        return !empty($product->barcode);
    });
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Barcode</title>
    <style>
        @page {
            margin: 6mm; /* hilangkan margin bawaan */
        }
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            width: 20%;              /* 5 kolom */
            padding: 3mm;            /* jarak antar isi */
            text-align: center;
            vertical-align: top;
            /* border: 1px solid #ccc;  garis tipis agar rapi */
        }
        .barcode-img {
            max-width: 100%;
            height: 10mm;            /* tinggi barcode lebih kecil */
            margin-bottom: 4px;
        }
        .barcode-number {
            font-size: 9pt;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .product-name {
            font-size: 6pt;
            margin-bottom: 2px;
        }
        .product-price {
            font-size: 8pt;
            font-weight: bold;
            color: #e74c3c;
        }
    </style>
</head>
<body>
    @if($productsWithBarcode->count() > 0)
        @foreach($productsWithBarcode->chunk(30) as $pageProducts)
            <table>
                @foreach($pageProducts->chunk(5) as $rowProducts)
                    <tr>
                        @foreach($rowProducts as $product)
                            <td>
                                {{-- Barcode --}}
                                <img class="barcode-img"
                                     src="data:image/png;base64,{{ DNS1DFacade::getBarcodePNG($product->barcode, 'C128', 1.5, 40) }}"
                                     alt="barcode"><br>

                                {{-- Nomor Barcode --}}
                                <div class="barcode-number">
                                    {{ $product->barcode }}
                                </div>

                                {{-- Nama Produk --}}
                                <div class="product-name">
                                    {{ $product->nama_produk }}
                                </div>

                                {{-- Harga --}}
                                <div class="product-price">
                                    Rp {{ number_format($product->harga_jual, 0, ',', '.') }}
                                </div>
                            </td>
                        @endforeach

                        {{-- Tambah kolom kosong jika kurang dari 5 --}}
                        @for($i = $rowProducts->count(); $i < 5; $i++)
                            <td></td>
                        @endfor
                    </tr>
                @endforeach
            </table>
            @if(!$loop->last)
                <div style="page-break-after: always;"></div>
            @endif
        @endforeach
    @else
        <div style="text-align: center; padding: 50px; font-size: 14pt;">
            Tidak ada produk dengan barcode untuk dicetak.
        </div>
    @endif
</body>
</html>
