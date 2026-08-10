# Mobile UI/UX Improvement Guide
## MegaKasir POS
Version : 1.0

---

# Tujuan

Dokumen ini menjadi acuan dalam menyempurnakan tampilan Mobile MegaKasir agar terasa seperti aplikasi mobile native, bukan sekadar tampilan desktop yang diperkecil.

Dokumen ini melengkapi:

- adaptive-web-design.md
- design-system.md
- adaptive-layout.md
- coding-standard.md

Fokus utama dokumen ini adalah meningkatkan User Experience (UX) dan User Interface (UI) berdasarkan hasil implementasi.

---

# Prinsip Utama

UI Mobile harus memenuhi prinsip berikut:

- Mudah digunakan dengan satu tangan.
- Memiliki area sentuh yang cukup besar.
- Memanfaatkan ruang layar secara efisien.
- Tidak menampilkan elemen yang tidak diperlukan.
- Menonjolkan aksi utama pengguna.
- Konsisten dengan identitas visual MegaKasir.

---

# Target Pengalaman Pengguna

Pengguna harus mampu melakukan transaksi tanpa merasa sedang menggunakan aplikasi desktop yang diperkecil.

Target waktu transaksi:

- Cari produk
- Tambahkan ke keranjang
- Checkout
- Bayar

Semua proses tersebut idealnya dapat dilakukan dalam waktu kurang dari 30 detik.

---

# Layout Mobile

Urutan halaman kasir harus menjadi:

```
Header

↓

Search

↓

Produk

↓

Keranjang

↓

Spacer

↓

Sticky Checkout

↓

Bottom Navigation
```

Tidak diperbolehkan ada panel kosong yang memenuhi sebagian besar layar.

---

# Header

## Tujuan

Memberikan identitas aplikasi tanpa mengurangi ruang konten.

## Standar

Tinggi:

```
56px
```

Isi:

- Logo
- Nama aplikasi
- Tanggal

Tidak menampilkan:

- Shortcut Keyboard
- Status desktop
- Toolbar yang tidak digunakan di mobile

Padding:

```
px-4
```

Shadow:

```
shadow-sm
```

---

# Search Bar

Search merupakan elemen pertama yang digunakan.

Standar:

Tinggi

```
48px
```

Border Radius

```
rounded-xl
```

Placeholder

```
Cari produk atau barcode...
```

Icon Search

```
20px
```

Jarak dari Header

```
16px
```

Jarak ke Product List

```
16px
```

---

# Product Grid

## Layout

```
grid-cols-2
```

Gap

```
16px
```

Padding halaman

```
16px
```

---

## Product Card

Gunakan card dengan struktur berikut.

```
+----------------------+

      Gambar Produk

-----------------------

Nama Produk

Nama Penjual

Harga

+----------------------+
```

Standar:

Border Radius

```
16px
```

Shadow

```
shadow-sm
```

Hover

Tidak digunakan.

Gunakan:

```
active:scale-95
```

---

# Gambar Produk

Rasio

```
1 : 1
```

Object Fit

```
cover
```

Placeholder menggunakan icon box apabila tidak memiliki gambar.

---

# Typography

Nama Produk

```
14px

font-semibold
```

Nama Penjual

```
12px

text-gray-500
```

Harga

```
18px

font-bold

Primary Color
```

---

# White Space

Gunakan spacing konsisten.

Komponen

```
16px
```

Isi Card

```
12px
```

Antar Button

```
8px
```

Antar Section

```
24px
```

---

# Keranjang

Keranjang tidak boleh menggunakan tinggi tetap.

Gunakan tinggi berdasarkan isi.

Saat kosong:

```
+--------------------+

🛒

Keranjang masih kosong

Cari produk untuk mulai transaksi.

+--------------------+
```

Tidak menggunakan icon berukuran besar.

Tinggi Empty State maksimal:

```
180px
```

---

# Cart Item

Gunakan card.

```
+--------------------------------+

Thumbnail

Nama Produk

SKU

[-] 2 [+]

Rp 25.000

+--------------------------------+
```

Standar:

Padding

```
16px
```

Radius

```
16px
```

Shadow

```
shadow-sm
```

---

# Quantity Stepper

Gunakan tombol bulat.

```
[-] 2 [+]

```

Ukuran tombol

```
36px
```

Touch Area

```
44px
```

---

# Empty State

Harus memberikan informasi.

Contoh

```
🛒

Keranjang masih kosong

Tambahkan produk untuk memulai transaksi.
```

Tidak menggunakan icon berukuran sangat besar.

---

# Bottom Navigation

Jumlah Menu

```
3
```

- Beranda
- Member
- Pengaturan

Tinggi

```
64px
```

Icon

```
24px
```

Label

```
11px
```

Menu aktif menggunakan warna Primary.

---

# Sticky Checkout

Saat terdapat item di keranjang, tampilkan sticky checkout.

```
--------------------------------

2 Item

Rp 45.000

Checkout →

--------------------------------
```

Posisi

Di atas Bottom Navigation.

Radius

```
24px
```

Shadow

```
shadow-lg
```

Padding

```
16px
```

---

# Safe Area

Gunakan safe area agar tidak tertutup oleh sistem operasi.

```
padding-bottom:
env(safe-area-inset-bottom)
```

Berlaku untuk:

- Bottom Navigation
- Sticky Checkout

---

# Animasi

Gunakan animasi ringan.

Button

```
active:scale-95
```

Card

```
transition

duration-200
```

Modal

```
opacity

translate-y
```

Hindari animasi yang mengganggu proses transaksi.

---

# Warna

Gunakan warna dari Design System.

Primary

Untuk:

- Header
- Button aktif
- Harga
- Checkout

Secondary

Untuk:

- Tombol Bayar

Surface

Untuk:

- Background

Outline

Untuk Border Card.

---

# Icon

Gunakan Material Symbols.

Ukuran standar

```
24px
```

Icon aksi utama dapat menggunakan

```
28px
```

---

# Touch Target

Semua tombol minimal

```
44 x 44 px
```

Tidak diperbolehkan lebih kecil.

---

# Scroll

Halaman menggunakan satu scroll utama.

Tidak diperbolehkan:

```
Scroll

↓

Scroll lagi

↓

Scroll lagi
```

Nested Scroll harus dihindari.

---

# Loading

Gunakan Skeleton Loading.

Search

```
██████████
```

Product

```
████

████

████
```

Cart

```
██████████
```

Hindari spinner penuh layar.

---

# Error State

Contoh:

```
Produk gagal dimuat.

[Coba Lagi]
```

Gunakan Empty State, bukan alert browser.

---

# Performance

Target FPS

```
60 FPS
```

Target Render

```
<100ms
```

Target Search

```
<300ms
```

Gunakan:

- Lazy Loading
- Debounce Search
- wire:key
- wire:loading

---

# Checklist Audit

## Layout

- [x] Tidak ada ruang kosong berlebihan.
- [x] Padding konsisten.
- [x] Grid rapi.
- [x] Tidak ada elemen desktop yang muncul.

---

## Header

- [x] Tinggi 56px.
- [x] Shadow ringan.
- [x] Padding konsisten.

---

## Search

- [x] Tinggi 48px.
- [x] Mudah ditekan.
- [x] Placeholder jelas.

---

## Product

- [x] Card proporsional.
- [x] Gambar persegi.
- [x] Harga terlihat jelas.

---

## Cart

- [x] Empty State informatif.
- [x] Tidak terlalu tinggi.
- [x] Quantity mudah digunakan.

---

## Bottom Navigation

- [x] Safe Area aktif.
- [x] Icon sejajar.
- [x] Menu aktif terlihat jelas.

---

## Sticky Checkout

- [x] Selalu terlihat saat ada item.
- [x] Tidak menutupi Bottom Navigation.
- [x] Total mudah dibaca.

---

## Payment

- [x] Mengikuti referensi pembayaran-mobile.html.
- [x] Tombol Bayar mudah dijangkau.
- [x] Nominal pembayaran mudah diinput.

---

# Standar Hasil Akhir

Implementasi dianggap selesai apabila memenuhi seluruh poin berikut:

- Layout mobile berbeda dengan desktop.
- Tidak ada komponen desktop yang diperkecil.
- Seluruh komponen mengikuti Design System.
- Seluruh area sentuh memenuhi standar mobile.
- Navigasi dapat digunakan dengan satu tangan.
- UI konsisten dengan referensi pada folder `docs/referensi`.
- Pengalaman pengguna terasa seperti aplikasi mobile native.
