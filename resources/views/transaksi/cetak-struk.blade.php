<pre>
====================================
{{ $toko->nama_toko }}
{{ $toko->alamat }}
{{ $toko->telepon }}
====================================
Kode Transaksi: {{ $transaksi->nota_transaksi }}
Kasir: {{ $transaksi->user->name }}
------------------------------------

Item             Qty    Harga      Subtotal
------------------------------------
@foreach ($transaksi->detailTransaksi as $item)
{{ str_pad($item->produk->nama_produk, 15) }} X {{ str_pad($item->jumlah, 5) }} Rp {{ str_pad(number_format($item->harga_satuan, 0, ',', '.'), 7) }} Rp {{ str_pad(number_format($item->total_harga, 0, ',', '.'), 10) }}
@endforeach

------------------------------------
Total: Rp {{ number_format($transaksi->total_setelah_diskon, 0, ',', '.') }}
Bayar: Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}
Kembalian: Rp {{ number_format($transaksi->total_bayar - $transaksi->total_setelah_diskon, 0, ',', '.') }}
Metode: {{ $transaksi->metodePembayaran->nama_metode ?? '-' }}
====================================
        ~ Terima Kasih ~
Barang yang sudah dibeli
tidak dapat dikembalikan.
====================================
</pre>
