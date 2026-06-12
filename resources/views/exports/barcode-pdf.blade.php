<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Barcode Produk</title>
    <style>
        @page {
            margin: 10px; /* Atur margin sesuai kebutuhan */
        }

        body {
            font-family: sans-serif;
            font-size: 10px;
            margin: 0; /* Hapus margin default body */
            padding: 0;
        }

        .barcode-wrapper {
            width: 100%;
            font-size: 0; /* Hilangkan celah antar inline-block jika perlu */
        }

        .barcode-box {
            float: left;
            width: 17.5%; /* Empat per baris */
            height: 80px;
            border: 1px solid #333;
            box-sizing: border-box;
            padding: 6px;
            text-align: center;
            margin-right: 6px;
            margin-bottom: 6px;
        }

        .barcode-label {
            font-weight: bold;
            font-size: 8px;
            margin-bottom: 4px;
            line-height: 1.2;
        }

        .barcode-img {
            margin: 2px 0;
        }

        .barcode-code {
            font-size: 15px;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    <div class="barcode-wrapper">
        @foreach ($produks as $index => $produk)
            <div class="barcode-box">
                <div class="barcode-label">
                    {{ $produk->nama_produk }} <br>
                    Rp {{ number_format($produk->harga_jual, 0, ',', '.') }}
                </div>
                <div class="barcode-img">
                    {!! DNS1D::getBarcodeHTML($produk->barcode, 'C128', 1, 25) !!}
                </div>
                <div class="barcode-code">{{ $produk->barcode }}</div>
            </div>

            @if (($index + 1) % 5 == 0)
                <div style="clear: both;"></div>
            @endif

            @if (($index + 1) % 50 == 0)
                <div style="page-break-after: always;"></div>
            @endif
        @endforeach
    </div>
</body>
</html>
