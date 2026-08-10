# Fitur Barang Titipan (Konsinyasi)

## Versi
1.0

## Status
Draft

---

# 1. Latar Belakang

Fitur **Barang Titipan (Konsinyasi)** digunakan untuk mengelola produk milik pihak lain yang dititipkan kepada toko untuk dijual.

Berbeda dengan produk milik toko, keuntungan dari barang titipan hanya berasal dari nilai bagi hasil yang telah disepakati untuk setiap produk yang terjual.

Contoh:

| Keterangan | Nilai |
|------------|------:|
| Harga jual | Rp5.000 |
| Keuntungan toko | Rp500 |
| Hak penjual | Rp4.500 |

Apabila 10 buah terjual maka:

- Omzet = Rp50.000
- Keuntungan toko = Rp5.000
- Uang yang menjadi hak penjual = Rp45.000

---

# 2. Tujuan

Fitur ini bertujuan untuk:

- Mengelola data penitip barang.
- Mengelola stok barang titipan.
- Menjual barang titipan melalui halaman kasir yang sama.
- Memisahkan transaksi produk toko dan produk titipan.
- Menghitung keuntungan toko dari sistem bagi hasil.
- Membuat laporan penyetoran kepada setiap penitip.
- Menyimpan histori setiap periode penitipan.

---

# 3. Konsep Utama

Barang titipan memiliki karakteristik berikut:

- Produk dimiliki oleh penitip.
- Toko hanya menjualkan.
- Toko memperoleh keuntungan tetap per item.
- Penjual memperoleh sisa harga jual.
- Stok barang titipan tidak mempengaruhi stok produk toko.
- Laporan keuntungan dipisahkan dari keuntungan penjualan produk toko.

---

# 4. Alur Bisnis

## 4.1 Menambahkan Penjual

Admin membuka menu:

```
Barang Titipan
    -> Penjual
```

Jika penjual belum tersedia maka admin menambahkan data seperti:

- Nama
- Nomor HP
- Alamat
- Keterangan

---

## 4.2 Menambahkan Barang Titipan

Setelah penjual tersedia, admin membuat data penitipan baru.

Data yang diinput:

- Penjual
- Tanggal penitipan
- Produk
- Harga jual
- Keuntungan toko per item
- Jumlah barang dititipkan

Contoh:

Penjual:

```
Ani
```

Produk:

```
Risol
```

Jumlah:

```
100 pcs
```

Harga jual:

```
Rp5.000
```

Keuntungan toko:

```
Rp500
```

Hak penjual per item otomatis:

```
Rp4.500
```

---

## 4.3 Produk Masuk ke Kasir

Setelah barang titipan disimpan maka produk otomatis tersedia pada halaman kasir.

Dari sisi kasir tidak ada perbedaan ketika memilih produk.

Kasir cukup memilih produk seperti biasa.

---

# 5. Alur Transaksi Kasir

Kasir dapat melakukan transaksi yang berisi:

- Produk toko
- Produk titipan
- Campuran keduanya

Contoh:

| Produk | Jenis |
|---------|--------|
| Aqua | Produk toko |
| Risol Ani | Barang titipan |
| Kopi | Produk toko |

Saat transaksi disimpan sistem akan memisahkan prosesnya.

---

## 5.1 Produk Toko

Produk toko diproses seperti biasa.

- Mengurangi stok produk toko.
- Menghasilkan keuntungan penjualan toko.

---

## 5.2 Produk Titipan

Produk titipan diproses berbeda.

Sistem:

- Mengurangi stok barang titipan.
- Menambah jumlah terjual.
- Menghitung keuntungan toko berdasarkan keuntungan per item.
- Menghitung hak penjual.

Produk titipan **tidak boleh mengurangi stok produk toko**.

---

# 6. Perhitungan

Contoh:

Harga jual

```
Rp5.000
```

Keuntungan toko

```
Rp500
```

Hak penjual

```
Rp4.500
```

Terjual:

```
20 pcs
```

Maka:

Omzet

```
20 x 5.000 = Rp100.000
```

Keuntungan toko

```
20 x 500 = Rp10.000
```

Hak penjual

```
20 x 4.500 = Rp90.000
```

---

# 7. Pencatatan Pemasukan

Keuntungan barang titipan **tidak boleh digabung dengan laba penjualan produk toko**.

Masuk pada pemasukan dengan tipe pemasukan:

```
📊 Bagi Hasil (bagi_hasil)
```

Sehingga laporan laba memiliki pemisahan seperti:

```
Laba Produk Toko
```

dan

```
Laba Bagi Hasil Barang Titipan
```

juga tercatat pada halaman

```
pemasukan
```

---

# 8. Data Penitipan

Setiap penitipan memiliki satu periode.

Contoh:

```
Ani
```

Tanggal:

```
10 April 2026
```

Barang:

| Produk | Qty |
|---------|----:|
| Risol | 100 |
| Pastel | 50 |
| Lumpia | 75 |

Untuk setiap produk ditampilkan:

- Harga jual
- Keuntungan toko
- Hak penjual
- Jumlah awal
- Jumlah terjual
- Sisa stok

---

# 9. Dashboard Detail Penitipan

Setiap periode penitipan menampilkan ringkasan.

Contoh:

```
Penjual
Ani
```

Tanggal Titip

```
10 April 2026
```

Status

```
Berjalan
```

Daftar barang:

| Produk | Titip | Terjual | Sisa |
|---------|------:|---------:|-----:|
| Risol |100|75|25|
| Pastel|50|50|0|
| Lumpia|75|20|55|

Ringkasan:

Total omzet

Total keuntungan toko

Total hak penjual

---

# 10. Penyelesaian Penitipan

Ketika periode penitipan selesai maka admin memilih:

```
Selesaikan Penjualan
```

Fitur ini digunakan ketika akan melakukan penyetoran kepada penitip.

---

## 10.1 Jika Semua Barang Terjual

Contoh:

Dititipkan

```
100 pcs
```

Terjual

```
100 pcs
```

Dikembalikan

```
0 pcs
```

Hak penjual dihitung berdasarkan seluruh barang yang terjual.

Status menjadi:

```
Selesai
```

---

## 10.2 Jika Tidak Habis Terjual

Contoh:

Dititipkan

```
100 pcs
```

Terjual

```
80 pcs
```

Dikembalikan

```
20 pcs
```

Hak penjual hanya dihitung dari:

```
80 pcs
```

Sedangkan:

```
20 pcs
```

dicatat sebagai barang yang dikembalikan.

Status menjadi:

```
Selesai
```

---

# 11. Histori Penitipan

Setelah penyelesaian dilakukan maka periode tersebut ditutup.

Periode berikutnya akan menjadi data baru.

Contoh histori:

| Tanggal | Penjual | Status |
|---------|----------|---------|
|10 April 2026|Ani|Selesai|
|11 April 2026|Ani|Selesai|
|12 April 2026|Ani|Berjalan|

Masing-masing periode memiliki laporan tersendiri.

Tidak boleh menggabungkan transaksi dari periode yang berbeda.

---

# 12. Status Penitipan

Kemungkinan status:

| Status | Keterangan |
|----------|------------|
| Draft | Baru dibuat |
| Berjalan | Sedang dijual |
| Selesai | Sudah disetor ke penjual |

---

# 13. Hak Akses

Admin dapat:

- Menambah penjual
- Mengubah penjual
- Menghapus penjual
- Menambah penitipan
- Mengubah penitipan
- Menyelesaikan penitipan
- Melihat laporan
- Menjual barang titipan melalui halaman kasir.

Kasir:

- Menjual barang titipan melalui halaman kasir.
- Tidak dapat menyelesaikan penitipan.

---

# 14. Struktur Menu

```
Barang Titipan
│
├── Penjual
│
├── Penitipan Barang
      ├── Berjalan
      ├── Selesai
      └── Detail
```

Untuk Laporan Barang Titipan masuk pada menu :

```
Pelaporan
```

---

# 15. Ringkasan Proses

```
Tambah Penjual
        │
        ▼
Tambah Penitipan
        │
        ▼
Produk muncul di Kasir
        │
        ▼
Transaksi Penjualan
        │
        ├── Produk toko
        │       └── Mengurangi stok toko
        │
        └── Produk titipan
                ├── Mengurangi stok titipan
                ├── Menambah jumlah terjual
                ├── Menghitung keuntungan toko
                └── Menghitung hak penjual
        │
        ▼
Admin melihat progres penjualan
        │
        ▼
Selesaikan Penjualan
        │
        ├── Hitung barang terjual
        ├── Hitung barang dikembalikan
        ├── Hitung hak penjual
        └── Tutup periode penitipan
        │
        ▼
Masuk ke Histori
```

---
ked
# 16. Catatan Implementasi

- Barang titipan harus memiliki tabel stok terpisah dari stok produk toko.
- Produk titipan tetap dapat dipilih pada halaman kasir.
- Saat transaksi, sistem harus memisahkan proses penyimpanan produk toko dan produk titipan.
- Keuntungan barang titipan dicatat sebagai **Pemasukan Bagi Hasil**, bukan laba penjualan produk toko.
- Setiap penyelesaian penitipan membentuk satu histori periode yang tidak dapat digabung dengan periode lainnya.
- Produk yang tidak terjual harus tercatat sebagai barang yang dikembalikan kepada penitip.
- Semua laporan harus dapat ditelusuri kembali berdasarkan periode penitipan.
