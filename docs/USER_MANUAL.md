# Panduan Penggunaan Aplikasi MegaKasir
### Sistem Point of Sale (POS) untuk Manajemen Bisnis Lengkap

---

> **Versi Dokumen:** 1.0  
> **Terakhir Diperbarui:** April 2026  
> **Platform:** Laravel + Filament Admin Panel

---

## Daftar Isi

1. [Pendahuluan](#1-pendahuluan)
2. [Manajemen Pengguna & Akses](#2-manajemen-pengguna--akses)
3. [Master Data](#3-master-data)
   - 3.1 [Kategori Produk](#31-kategori-produk)
   - 3.2 [Satuan Produk](#32-satuan-produk)
   - 3.3 [Supplier](#33-supplier)
   - 3.4 [Produk](#34-produk)
   - 3.5 [Pelanggan](#35-pelanggan)
   - 3.6 [Metode Pembayaran](#36-metode-pembayaran)
   - 3.7 [Pajak PPN](#37-pajak-ppn)
   - 3.8 [Shift Kerja](#38-shift-kerja)
   - 3.9 [Kode Diskon](#39-kode-diskon)
4. [Proses Transaksi Kasir](#4-proses-transaksi-kasir)
5. [Manajemen Stok](#5-manajemen-stok)
   - 5.1 [Stok Masuk](#51-stok-masuk)
   - 5.2 [Stok Keluar](#52-stok-keluar)
   - 5.3 [Penyesuaian Stok (Opname)](#53-penyesuaian-stok-opname)
6. [Keuangan](#6-keuangan)
   - 6.1 [Pemasukan](#61-pemasukan)
   - 6.2 [Pengeluaran](#62-pengeluaran)
   - 6.3 [Kasbon & Piutang Pelanggan](#63-kasbon--piutang-pelanggan)
7. [Laporan & Dasbor](#7-laporan--dasbor)
8. [Pengaturan Sistem](#8-pengaturan-sistem)
9. [Troubleshooting](#9-troubleshooting)

---

## 1. Pendahuluan

**MegaKasir** adalah aplikasi kasir berbasis web yang dirancang untuk membantu pengelolaan bisnis ritel secara menyeluruh. Aplikasi ini tidak hanya berfungsi sebagai mesin kasir, tetapi juga mencakup:

- **Penjualan** — Proses transaksi dari pemilihan produk hingga cetak struk
- **Inventaris** — Pencatatan stok masuk, keluar, dan penyesuaian fisik (opname)
- **Keuangan** — Pemasukan, pengeluaran, dan jurnal akuntansi otomatis
- **Laporan** — Dasbor bisnis real-time dan laporan periodik
- **Manajemen Akses** — Pengaturan hak akses per pengguna berdasarkan peran (role)

### Keunggulan Utama

| Fitur | Keterangan |
|-------|------------|
| **FIFO Otomatis** | Harga pokok penjualan (HPP) dihitung berdasarkan batch stok yang masuk lebih dulu |
| **Harga Fleksibel** | Dukungan harga eceran, harga paket, dan diskon kuantitas |
| **Kasbon** | Transaksi kredit untuk pelanggan terpercaya dengan pelacakan pelunasan |
| **Cetak Struk** | Mendukung printer lokal, Bluetooth, dan Thermal Agent (cloud) |
| **Akuntansi Otomatis** | Setiap transaksi otomatis membuat jurnal akuntansi double-entry |

---

## 2. Manajemen Pengguna & Akses

Aplikasi menggunakan sistem **Role & Permission (Filament Shield)** yang memungkinkan setiap pengguna hanya dapat mengakses menu sesuai wewenangnya.

### 2.1 Konsep Role dan Permission

- **Role (Peran):** Kelompok wewenang yang diberikan kepada pengguna. Contoh: *Admin*, *Manager*, *Kasir*, *Staf Gudang*.
- **Permission (Izin):** Aksi spesifik yang diizinkan, seperti melihat produk, membuat transaksi, atau menghapus data.

### 2.2 Peran Umum yang Disarankan

| Peran | Akses Yang Diberikan |
|-------|---------------------|
| **Admin** | Akses penuh ke seluruh menu termasuk pengaturan dan penghapusan data |
| **Manager** | Laporan, inventaris, keuangan — tanpa penghapusan data |
| **Kasir** | Hanya halaman Kasir untuk proses transaksi |
| **Staf Gudang** | Stok Masuk, Stok Keluar, dan Penyesuaian Stok |
| **Akuntan** | Pemasukan, Pengeluaran, Jurnal, dan Tutup Buku |

### 2.3 Cara Membuat Role Baru

1. Buka menu **Pengaturan → Manajemen Peran (Roles)**
2. Klik tombol **+ Tambah Role**
3. Isi nama role (contoh: `kasir`, `manager`)
4. Centang permission yang ingin diberikan pada role tersebut
   - `view` — Melihat daftar data
   - `create` — Membuat data baru
   - `update` — Mengubah data
   - `delete` — Menghapus data
5. Klik **Simpan**

### 2.4 Cara Menetapkan Role ke Pengguna

1. Buka menu **Pengaturan → Pengguna (Users)**
2. Klik pengguna yang ingin diubah
3. Pada kolom **Role**, pilih role yang sesuai
4. Klik **Simpan**

> **Tips:** Satu pengguna dapat memiliki lebih dari satu role jika diperlukan. Namun, untuk keamanan dan kejelasan tanggung jawab, disarankan satu pengguna hanya memiliki satu role.

---

## 3. Master Data

Master data adalah data dasar yang harus diisi terlebih dahulu sebelum aplikasi dapat digunakan. Urutan pengisian yang disarankan:

```
Satuan Produk → Kategori Produk → Supplier → Produk → Pelanggan
→ Metode Pembayaran → Pajak PPN → Shift Kerja
```

---

### 3.1 Kategori Produk

**Tujuan:** Mengelompokkan produk agar mudah dicari dan difilter.

**Cara Input:**
1. Buka menu **Master Data → Kategori Produk**
2. Klik **+ Tambah Kategori**
3. Isi **Nama Kategori** (contoh: "Minuman", "Makanan Ringan", "Peralatan Rumah Tangga")
4. Isi **Keterangan** jika diperlukan
5. Klik **Simpan**

> **Tips:** Buat kategori yang cukup spesifik untuk memudahkan pencarian, namun tidak terlalu banyak agar tidak membingungkan kasir. Disarankan tidak lebih dari 20 kategori utama.

---

### 3.2 Satuan Produk

**Tujuan:** Mendefinisikan satuan pengukuran produk (pcs, box, lusin, kg, dll).

**Cara Input:**
1. Buka menu **Master Data → Satuan Produk**
2. Klik **+ Tambah Satuan**
3. Isi **Nama Satuan** (contoh: "pcs", "kardus", "lusin", "kg")
4. Klik **Simpan**

> **Penting:** Satuan yang paling kecil (mis. "pcs" atau "gram") digunakan sebagai satuan dasar sistem untuk perhitungan FIFO. Pastikan setiap produk memiliki satuan terkecilnya.

---

### 3.3 Supplier

**Tujuan:** Mencatat data pemasok produk untuk keperluan pembelian.

**Cara Input:**
1. Buka menu **Master Data → Supplier**
2. Klik **+ Tambah Supplier**
3. Isi data:
   - **Nama Supplier** — Nama perusahaan atau perorangan
   - **Alamat** — Alamat lengkap supplier
   - **Telepon** — Nomor telepon/WhatsApp supplier
   - **Keterangan** — Catatan tambahan
4. Klik **Simpan**

---

### 3.4 Produk

**Tujuan:** Mengelola semua produk yang dijual di toko.

**Cara Input Produk Baru:**
1. Buka menu **Master Data → Produk**
2. Klik **+ Tambah Produk**
3. Isi data wajib:
   - **Nama Produk** — Nama lengkap produk
   - **Kategori Produk** — Pilih dari daftar yang tersedia
   - **Satuan Produk** — Pilih satuan dasar (satuan terkecil)
   - **Harga Beli** — Harga perolehan produk dari supplier
   - **Harga Jual** — Harga yang akan ditampilkan di kasir
   - **Stok** — Jumlah awal (bisa diisi 0 jika belum ada stok)
   - **Stok Minimal** — Batas minimum stok sebelum peringatan muncul
4. Isi data opsional:
   - **Kode Produk / Barcode** — Jika dikosongkan, sistem akan membuat otomatis
   - **Supplier** — Pilih supplier utama produk ini
   - **Gambar** — Foto produk (JPG/PNG)
   - **Keterangan** — Catatan tambahan
5. Klik **Simpan**

#### Fitur Harga Lanjutan

**a. Harga Eceran (Dual Pricing)**

Digunakan jika produk dijual dalam dua satuan berbeda, misalnya "kardus" (isi 12 pcs) dan "pcs" terpisah.

1. Aktifkan opsi **Memiliki Harga Eceran**
2. Isi:
   - **Satuan Paket** — Satuan besar (mis. "kardus")
   - **Satuan Eceran** — Satuan kecil (mis. "pcs")
   - **Jumlah per Paket** — Isi 12 jika 1 kardus = 12 pcs
   - **Harga Paket** — Harga jual per kardus
   - **Harga per Eceran** — Harga jual per pcs

**b. Diskon Kuantitas (Tiered Discount)**

Digunakan jika ada diskon khusus untuk pembelian dalam jumlah tertentu.

1. Aktifkan opsi **Memiliki Diskon Kuantitas**
2. Tambahkan baris diskon:
   - **Minimal Qty** — Mulai berlaku dari berapa unit
   - **Maksimal Qty** — Batas atas (kosongkan untuk tanpa batas)
   - **Tipe Diskon** — Persen (%) atau Nominal (Rp)
   - **Nilai Diskon** — Besaran diskon

**c. Izin Kode Diskon**

Centang **Izinkan Kode Diskon** jika produk ini boleh mendapat potongan dari kode promo. Jika tidak dicentang, kode diskon tidak akan berlaku untuk produk ini meski kode valid.

> **Tips Efisiensi:** Gunakan fitur **Import Excel** untuk menambahkan banyak produk sekaligus. Unduh template Excel dari halaman produk, isi data, lalu unggah kembali.

---

### 3.5 Pelanggan

**Tujuan:** Mencatat data pelanggan, terutama untuk transaksi kasbon (kredit).

**Cara Input:**
1. Buka menu **Master Data → Pelanggan**
2. Klik **+ Tambah Pelanggan**
3. Isi data:
   - **Nama** — Nama lengkap pelanggan
   - **Telepon** — Nomor HP untuk konfirmasi pelunasan
   - **Alamat** — Alamat pelanggan
4. Klik **Simpan**

> **Catatan:** Kolom **Saldo Kasbon** diisi otomatis oleh sistem berdasarkan transaksi kasbon yang belum lunas. Tidak perlu diisi manual.

---

### 3.6 Metode Pembayaran

**Tujuan:** Menentukan cara pembayaran yang diterima toko.

**Cara Input:**
1. Buka menu **Pengaturan → Metode Pembayaran**
2. Klik **+ Tambah Metode**
3. Isi data:
   - **Nama Metode** — Contoh: "Tunai", "Transfer BCA", "GoPay", "QRIS"
   - **Keterangan** — Instruksi pembayaran (opsional)
   - **Aktif** — Aktifkan/nonaktifkan metode ini
   - **Apakah Tunai?** — Centang jika pembayaran diterima langsung (kas fisik), tidak untuk transfer
4. Klik **Simpan**

> **Penting:** Flag **Apakah Tunai?** mempengaruhi laporan arus kas. Transfer bank atau dompet digital sebaiknya tidak dicentang sebagai tunai.

---

### 3.7 Pajak PPN

**Tujuan:** Mengatur tarif Pajak Pertambahan Nilai yang dikenakan pada transaksi.

**Cara Input:**
1. Buka menu **Pengaturan → Pajak PPN**
2. Klik **+ Tambah Pajak**
3. Isi data:
   - **Nama** — Contoh: "PPN 11%"
   - **Persen** — Masukkan angka (contoh: 11 untuk 11%)
   - **Tanggal Berlaku** — Mulai kapan tarif ini aktif
   - **Aktif** — Centang untuk mengaktifkan
4. Klik **Simpan**

> **Catatan:** Hanya satu pajak yang boleh aktif dalam satu waktu. Jika ada perubahan tarif pajak, buat entri baru dengan tanggal berlaku baru dan nonaktifkan yang lama.

---

### 3.8 Shift Kerja

**Tujuan:** Mendefinisikan jadwal kerja kasir agar setiap transaksi tercatat dalam shift yang benar.

**Cara Input:**
1. Buka menu **Pengaturan → Shift Kerja**
2. Klik **+ Tambah Shift**
3. Isi data:
   - **Nama Shift** — Contoh: "Pagi", "Siang", "Malam"
   - **Jam Mulai** — Contoh: 08:00
   - **Jam Selesai** — Contoh: 16:00
   - **Aktif** — Centang untuk mengaktifkan shift ini
4. Klik **Simpan**

> **Catatan:** Sistem mendukung shift yang melewati tengah malam (contoh: Shift Malam 20:00 – 02:00). Saat kasir membuka halaman Kasir, sistem akan otomatis mendeteksi shift yang sedang berjalan berdasarkan jam saat ini.

---

### 3.9 Kode Diskon

**Tujuan:** Membuat kode promo yang dapat dimasukkan oleh kasir saat transaksi.

**Cara Input:**
1. Buka menu **Master Data → Kode Diskon**
2. Klik **+ Tambah Kode Diskon**
3. Isi data:
   - **Kode** — Kode unik promo (contoh: `LEBARAN2026`, `DISKON50`)
   - **Nama Diskon** — Deskripsi promo (contoh: "Promo Hari Raya")
   - **Tipe Diskon** — Persen (%) atau Nominal (Rp)
   - **Nilai Diskon** — Besaran potongan
   - **Minimal Pembelian** — Belanja minimum agar kode berlaku (isi 0 jika tanpa syarat)
   - **Tanggal Mulai** — Kapan kode mulai berlaku
   - **Tanggal Berakhir** — Kapan kode kadaluarsa
   - **Maksimal Penggunaan** — Berapa kali kode boleh dipakai (kosongkan untuk tanpa batas)
   - **Aktif** — Centang untuk mengaktifkan
4. Klik **Simpan**

> **Catatan:** Kode diskon hanya berlaku untuk produk yang diaktifkan opsi **Izinkan Kode Diskon**-nya. Pastikan pengaturan tersebut sudah dicentang pada produk yang ingin dikenakan promo.

---

## 4. Proses Transaksi Kasir

Halaman **Kasir** adalah inti dari aplikasi ini. Di sinilah proses penjualan berlangsung dari pemilihan produk hingga cetak struk.

### 4.1 Membuka Halaman Kasir

1. Klik menu **Kasir** di navigasi utama
2. Sistem akan otomatis mendeteksi **shift kerja** yang sedang berjalan
3. Jika shift tidak terdeteksi otomatis, pilih shift secara manual dari dropdown

### 4.2 Langkah Transaksi Penjualan

#### Langkah 1: Tambahkan Produk ke Keranjang

**Cara A — Scan Barcode:**
- Arahkan scanner barcode ke produk
- Produk akan otomatis masuk ke keranjang

**Cara B — Cari Manual:**
1. Klik kolom pencarian produk
2. Ketik nama produk atau kode produk
3. Pilih produk dari daftar saran yang muncul
4. Atur jumlah (qty) yang diinginkan

**Jika produk memiliki harga eceran:**
- Pilih tipe satuan: **Paket** (misal: kardus) atau **Eceran** (misal: pcs)
- Harga akan menyesuaikan otomatis

**Jika produk memiliki diskon kuantitas:**
- Diskon akan diterapkan otomatis saat jumlah memenuhi syarat

#### Langkah 2: Tinjau Keranjang

Periksa daftar produk yang sudah ditambahkan:
- **Nama Produk** dan **Satuan** yang dipilih
- **Harga Satuan** (sudah termasuk diskon kuantitas jika ada)
- **Jumlah** — klik untuk mengubah jika perlu
- **Subtotal** per baris
- **HPP** dan **Laba** per baris (hanya terlihat untuk admin/manager)

Untuk menghapus produk dari keranjang, klik ikon hapus (🗑) di baris tersebut.

#### Langkah 3: Masukkan Kode Diskon (Opsional)

1. Klik kolom **Kode Diskon**
2. Ketik kode promo (contoh: `LEBARAN2026`)
3. Klik **Terapkan**
4. Sistem akan memvalidasi kode: aktif, belum kadaluarsa, memenuhi minimal pembelian
5. Jika valid, potongan akan ditampilkan di total

#### Langkah 4: Pilih Pelanggan (Opsional / Wajib untuk Kasbon)

- Untuk transaksi tunai tanpa data pelanggan: lewati langkah ini
- Untuk transaksi **kasbon (kredit)**: wajib pilih pelanggan
  1. Klik kolom **Pelanggan**
  2. Cari dan pilih nama pelanggan
  3. Jika pelanggan baru, klik **+ Tambah Pelanggan Baru**

#### Langkah 5: Pilih Metode Pembayaran & Status

1. Pilih **Metode Pembayaran** (Tunai, Transfer, QRIS, dll.)
2. Pilih **Status Pembayaran:**
   - **Lunas** — Pelanggan membayar penuh sekarang
   - **Kasbon** — Pelanggan bayar nanti (perlu pilih pelanggan)
3. Masukkan **Jumlah Bayar** (untuk tunai)
4. Sistem otomatis menghitung **Kembalian**

#### Langkah 6: Proses & Cetak Struk

1. Periksa **Grand Total** sekali lagi
2. Klik tombol **Bayar / Proses Transaksi**
3. Sistem akan:
   - Menyimpan transaksi dengan nomor nota unik (format: `TRX/YYYYMMDD/XXXX`)
   - **Mengurangi stok produk secara otomatis** menggunakan metode FIFO
   - Mencatat HPP berdasarkan harga beli dari batch stok tertua
   - Membuat jurnal akuntansi secara otomatis
4. Struk akan otomatis dicetak (jika printer terkonfigurasi)
5. Klik **Cetak Ulang** jika struk perlu dicetak lagi

> **Penting — Relasi Stok dan Transaksi:**  
> Setiap kali transaksi berhasil disimpan, stok produk berkurang secara otomatis. Sistem menggunakan metode **FIFO (First In, First Out)** — artinya stok yang pertama kali masuk akan dijual pertama. Ini memastikan perhitungan HPP akurat dan sesuai dengan aturan akuntansi persediaan.

### 4.3 Membatalkan Transaksi

Jika terjadi kesalahan setelah transaksi disimpan:
1. Buka menu **Transaksi** dan cari transaksi yang ingin dibatalkan
2. Klik tombol **Batalkan Transaksi**
3. Isi alasan pembatalan
4. Konfirmasi pembatalan

> **Catatan:** Pembatalan transaksi akan **mengembalikan stok produk** ke kondisi sebelum transaksi. Jurnal akuntansi reversal juga akan dibuat otomatis.

### 4.4 Riwayat Transaksi

- Buka menu **Transaksi** untuk melihat semua riwayat penjualan
- Gunakan filter **Tanggal**, **Status**, **Kasir**, atau **Shift** untuk mempersempit pencarian
- Klik baris transaksi untuk melihat detail lengkap termasuk produk yang dibeli

---

## 5. Manajemen Stok

Modul stok mengelola pergerakan barang: masuk dari supplier, keluar karena kerusakan/hilang, dan penyesuaian dari stock opname.

> **Relasi Penting:** Stok produk diperbarui secara otomatis oleh tiga sumber:
> 1. **Transaksi Penjualan** → stok berkurang
> 2. **Stok Masuk** → stok bertambah
> 3. **Penyesuaian Stok** → stok naik atau turun sesuai selisih opname

---

### 5.1 Stok Masuk

**Tujuan:** Mencatat pembelian barang dari supplier. Setiap entri stok masuk membentuk satu **batch** dengan harga beli tersendiri untuk keperluan perhitungan FIFO.

**Cara Input:**
1. Buka menu **Stok → Stok Masuk**
2. Klik **+ Tambah Stok Masuk**
3. Isi data:
   - **Produk** — Pilih produk yang diterima
   - **Jumlah** — Berapa unit yang diterima
   - **Satuan** — Satuan yang digunakan (sesuai surat jalan)
   - **Harga Beli** — Harga perolehan per satuan pada pengiriman ini
   - **Tanggal Masuk** — Tanggal barang diterima
   - **Keterangan** — Nomor PO, nomor surat jalan, atau catatan lain
4. Klik **Simpan**

**Yang Terjadi Secara Otomatis:**
- Stok produk bertambah sejumlah yang diinput
- Satu batch FIFO baru terbentuk dengan harga beli tersebut
- Catatan pengeluaran (pembelian) otomatis dibuat di modul Keuangan
- Jurnal akuntansi otomatis dibuat: Debit Persediaan, Kredit Kas/Hutang

> **Tips:** Selalu isi **Tanggal Masuk** dengan tanggal aktual penerimaan barang, bukan tanggal input data. Ini penting untuk urutan FIFO yang akurat.

---

### 5.2 Stok Keluar

**Tujuan:** Mencatat barang yang keluar bukan karena penjualan — misalnya barang rusak, kadaluarsa, hilang, atau retur ke supplier.

**Cara Input:**
1. Buka menu **Stok → Stok Keluar**
2. Klik **+ Tambah Stok Keluar**
3. Isi data:
   - **Produk** — Pilih produk yang keluar
   - **Jumlah** — Berapa unit yang keluar
   - **Tanggal Keluar** — Tanggal kejadian
   - **Keterangan** — Alasan (contoh: "Barang kadaluarsa", "Hilang saat gudang", "Retur ke supplier")
4. Klik **Simpan**

**Yang Terjadi Secara Otomatis:**
- Stok produk berkurang sejumlah yang diinput
- Sistem memotong batch FIFO tertua secara otomatis
- HPP barang keluar dihitung dari harga beli batch
- Catatan kerugian otomatis dibuat di modul Keuangan

> **Perbedaan Stok Keluar vs Transaksi Penjualan:**  
> - **Transaksi** = Barang keluar karena **dijual** → menghasilkan pendapatan  
> - **Stok Keluar** = Barang keluar karena **rusak/hilang/retur** → dicatat sebagai kerugian

---

### 5.3 Penyesuaian Stok (Opname)

**Tujuan:** Menyesuaikan stok sistem dengan hasil perhitungan fisik barang di gudang (stock opname).

**Cara Input:**
1. Buka menu **Stok → Penyesuaian Stok**
2. Klik **+ Tambah Penyesuaian**
3. Isi data:
   - **Produk** — Pilih produk yang diopname
   - **Stok Fisik** — Jumlah aktual hasil hitungan fisik
   - **Tanggal Penyesuaian** — Tanggal opname dilakukan
   - **Keterangan** — Catatan (contoh: "Opname bulanan Maret 2026")
4. Klik **Simpan**

**Yang Terjadi Secara Otomatis:**
- Sistem menampilkan **Stok Sistem** (sesuai database) secara otomatis
- **Selisih** dihitung: Stok Fisik - Stok Sistem
- Jika **selisih positif** (stok fisik > sistem): Sistem membuat **Stok Masuk** untuk kelebihan tersebut
- Jika **selisih negatif** (stok fisik < sistem): Sistem membuat **Stok Keluar** untuk kekurangan tersebut
- **Tidak bisa diubah** setelah disimpan (kecuali kolom keterangan)

> **Tips Opname:**  
> Lakukan opname saat toko tidak beroperasi atau di luar jam sibuk. Pastikan tidak ada transaksi yang sedang berjalan saat opname dilakukan agar data stok sistem akurat.

---

## 6. Keuangan

Modul keuangan mencatat semua pergerakan uang di toko: pemasukan, pengeluaran, piutang pelanggan (kasbon), dan jurnal akuntansi.

---

### 6.1 Pemasukan

**Tujuan:** Mencatat semua pendapatan selain dari transaksi penjualan (yang sudah otomatis tercatat).

**Tipe Pemasukan yang Tersedia:**
| Tipe | Keterangan |
|------|------------|
| Saldo Awal | Modal pertama kali membuka toko |
| Modal Tambahan | Tambahan modal dari pemilik |
| Bagi Hasil | Pendapatan dari kerjasama bisnis |
| Pinjaman | Dana pinjaman yang masuk |
| Investasi | Investasi dari pihak lain |
| Pendapatan Lain | Pendapatan non-penjualan |
| Lainnya | Kategori umum |

**Cara Input:**
1. Buka menu **Keuangan → Pemasukan**
2. Klik **+ Tambah Pemasukan**
3. Pilih **Tipe Pemasukan**
4. Isi tanggal, jumlah, dan keterangan
5. Unggah bukti (foto kuitansi/bukti transfer) jika ada
6. Klik **Simpan**

---

### 6.2 Pengeluaran

**Tujuan:** Mencatat semua pengeluaran operasional toko (di luar pembelian stok yang sudah otomatis tercatat).

**Cara Input:**
1. Buka menu **Keuangan → Pengeluaran**
2. Klik **+ Tambah Pengeluaran**
3. Pilih **Kategori Pengeluaran**
4. Isi tanggal, jumlah, nama pengeluaran, dan keterangan
5. Unggah bukti pengeluaran jika ada
6. Klik **Simpan**

> **Catatan:** Pengeluaran dari pembelian stok (Stok Masuk) dan kerugian barang (Stok Keluar) sudah **otomatis tercatat** oleh sistem. Jangan memasukkan ulang pengeluaran tersebut secara manual untuk menghindari duplikasi data keuangan.

---

### 6.3 Kasbon & Piutang Pelanggan

**Kasbon** adalah fasilitas kredit di mana pelanggan mengambil barang sekarang dan membayar nanti.

#### Cara Transaksi Kasbon

1. Di halaman Kasir, setelah memilih produk
2. Pilih pelanggan (wajib)
3. Pilih status pembayaran: **Kasbon**
4. Masukkan metode pembayaran jika ada pembayaran DP (uang muka)
5. Proses transaksi — sisa tagihan tercatat sebagai piutang pelanggan

#### Cara Mencatat Pelunasan Kasbon

1. Buka menu **Keuangan → Pembayaran Kasbon**
2. Cari transaksi yang ingin dilunasi (cari berdasarkan nama pelanggan atau nomor nota)
3. Klik **+ Catat Pembayaran**
4. Isi:
   - **Jumlah Bayar** — Jumlah yang dibayarkan (bisa sebagian)
   - **Metode Pembayaran** — Cara pelunasan
   - **Tanggal Bayar** — Tanggal uang diterima
   - **Catatan** — Keterangan tambahan
5. Klik **Simpan**

**Yang Terjadi Secara Otomatis:**
- Sisa tagihan di transaksi berkurang
- Jika sudah lunas, status transaksi berubah menjadi **Lunas**
- Saldo kasbon pelanggan diperbarui

> **Tips Monitoring Kasbon:**  
> Buka menu **Master Data → Pelanggan** untuk melihat kolom **Saldo Kasbon** setiap pelanggan. Pelanggan dengan saldo kasbon tinggi dapat diprioritaskan untuk ditagih.

---

## 7. Laporan & Dasbor

### 7.1 Dasbor Utama

Halaman dasbor menampilkan ringkasan bisnis secara real-time. Tersedia beberapa widget:

| Widget | Informasi yang Ditampilkan |
|--------|---------------------------|
| **Ringkasan Transaksi** | Total transaksi hari ini, pendapatan, pengeluaran, dan laba |
| **Ringkasan Bisnis Bulanan** | Omzet, HPP (FIFO), laba kotor, dan margin laba bulan ini |
| **Grafik Laba Harian** | Grafik batang laba kotor per hari dalam bulan berjalan |
| **Grafik Penjualan vs HPP** | Perbandingan antara total penjualan dan biaya barang |
| **Arus Kas** | Ringkasan pemasukan dan pengeluaran |
| **Status Persediaan** | Produk dengan stok di bawah minimal |

### 7.2 Cara Membaca Laporan

**Laba Kotor vs Laba Bersih:**
- **Laba Kotor** = Omzet Penjualan - HPP (Harga Pokok Penjualan berdasarkan FIFO)
- **Laba Bersih** = Laba Kotor - Semua Beban Operasional

**Margin Laba:**
- Margin (%) = (Laba ÷ Omzet) × 100
- Semakin tinggi persentase, semakin efisien toko Anda

### 7.3 Laporan Riwayat Transaksi

1. Buka menu **Transaksi**
2. Gunakan filter:
   - **Tanggal** — Pilih rentang tanggal
   - **Status** — Lunas / Kasbon / Batal
   - **Kasir** — Filter per pengguna
   - **Shift** — Filter per shift kerja
3. Klik **Ekspor** untuk mengunduh dalam format Excel

### 7.4 Laporan Riwayat Harga Produk

1. Buka menu **Produk → Riwayat Harga**
2. Pilih produk yang ingin dilihat histori harganya
3. Sistem menampilkan perubahan harga beli dan jual beserta tanggal perubahan

> **Tips:** Pantau dasbor setiap pagi sebelum toko dibuka untuk memastikan stok produk utama tidak di bawah batas minimum. Widget **Status Persediaan** akan menampilkan peringatan jika ada.

---

## 8. Pengaturan Sistem

### 8.1 Pengaturan Toko

1. Buka menu **Pengaturan → Pengaturan Toko**
2. Isi atau perbarui:
   - **Nama Toko** — Muncul di struk pelanggan
   - **Alamat** — Alamat toko di struk
   - **Telepon** — Nomor telepon toko
   - **Email** — Email toko
   - **Logo** — Unggah logo toko (muncul di struk)
3. Klik **Simpan**

### 8.2 Pengaturan Printer

MegaKasir mendukung tiga tipe koneksi printer:

| Tipe | Cara Kerja | Cocok Untuk |
|------|-----------|-------------|
| **Lokal** | Cetak langsung via nama printer OS | Printer terhubung ke komputer kasir |
| **Bluetooth** | Cetak via koneksi Bluetooth | Printer portabel/wireless |
| **Thermal Agent** | Cetak via layanan cloud | Printer di lokasi berbeda / multiple kasir |

**Cara Konfigurasi:**
1. Buka menu **Pengaturan → Pengaturan Printer**
2. Klik **+ Tambah Printer**
3. Pilih **Tipe Koneksi**
4. Isi detail sesuai tipe:
   - **Lokal:** Nama printer di sistem operasi
   - **Bluetooth:** Nama perangkat Bluetooth
   - **Thermal Agent:** URL server print agent
5. Klik **Simpan**

### 8.3 Saldo Awal (Pembukaan)

Jika baru pertama kali menggunakan aplikasi:
1. Buka menu **Pengaturan → Setup Saldo Awal**
2. Isi saldo kas awal dan posisi persediaan awal
3. Ini diperlukan agar laporan keuangan akurat dari awal

---

## 9. Troubleshooting

### 9.1 Produk Tidak Muncul di Halaman Kasir

**Penyebab:** Produk tidak aktif atau stok habis.

**Solusi:**
1. Buka menu **Master Data → Produk**
2. Cari produk yang dimaksud
3. Pastikan **Status Aktif** sudah dicentang
4. Periksa kolom **Stok** — jika 0, lakukan Stok Masuk terlebih dahulu

---

### 9.2 Kode Diskon Tidak Berlaku / Ditolak

**Penyebab Umum:**

| Pesan Error | Penyebab | Solusi |
|-------------|----------|--------|
| Kode tidak valid | Salah ketik | Periksa ejaan kode (case-sensitive) |
| Kode kadaluarsa | Tanggal berakhir sudah lewat | Perbarui tanggal di menu Kode Diskon |
| Minimum pembelian tidak terpenuhi | Total belanja kurang | Tambah produk hingga memenuhi syarat |
| Batas penggunaan habis | Kuota terpakai | Naikkan batas di menu Kode Diskon |
| Kode tidak aktif | Status dimatikan | Aktifkan kembali di menu Kode Diskon |

---

### 9.3 Stok Tidak Berkurang Setelah Transaksi

**Penyebab:** Transaksi belum benar-benar disimpan (status draft atau gagal simpan).

**Solusi:**
1. Buka menu **Transaksi**
2. Cari transaksi yang dimaksud (berdasarkan nomor nota atau tanggal)
3. Jika tidak ditemukan, transaksi belum tersimpan — ulangi proses kasir
4. Jika ditemukan dengan status **Batal**, stok memang tidak berkurang karena transaksi dibatalkan

---

### 9.4 Struk Tidak Mencetak

**Penyebab:** Masalah konfigurasi printer.

**Solusi:**
1. Buka **Pengaturan → Pengaturan Printer**
2. Pastikan nama printer sudah benar
3. Untuk printer **Lokal:** pastikan printer menyala dan terhubung ke komputer
4. Untuk printer **Bluetooth:** pastikan perangkat sudah dipasangkan (paired) di sistem operasi
5. Untuk **Thermal Agent:** buka halaman **Print Agent Settings** dan periksa status koneksi ke server

---

### 9.5 Saldo Kasbon Pelanggan Tidak Berubah Setelah Pelunasan

**Penyebab:** Pelunasan belum disimpan atau tersimpan dengan nilai 0.

**Solusi:**
1. Buka menu **Keuangan → Pembayaran Kasbon**
2. Periksa apakah pembayaran sudah tercatat
3. Jika belum, tambahkan pembayaran baru dengan jumlah yang benar
4. Setelah tersimpan, saldo kasbon pelanggan akan diperbarui otomatis

---

### 9.6 Data di Laporan / Dasbor Tidak Sesuai

**Penyebab Umum:**
- Filter tanggal salah
- Data transaksi diinput dengan tanggal yang salah
- Ada transaksi dengan status **Batal** yang ikut terhitung

**Solusi:**
1. Periksa filter rentang tanggal di halaman laporan
2. Klik **Reset Filter** untuk kembali ke tampilan default
3. Untuk memastikan akurasi, bandingkan dengan riwayat transaksi harian

---

### 9.7 Harga Produk Berubah Tidak Terduga

**Penyebab:** Seseorang memperbarui harga jual produk.

**Solusi:**
1. Buka menu **Produk → Riwayat Harga**
2. Pilih produk yang dimaksud
3. Lihat tanggal dan pengguna yang mengubah harga
4. Jika perubahan tidak sengaja, update kembali ke harga yang benar

---

### 9.8 Tidak Bisa Membuat Transaksi Kasbon

**Penyebab:** Pelanggan belum dipilih.

**Solusi:**
- Transaksi kasbon **wajib** memiliki data pelanggan
- Pilih pelanggan yang sudah terdaftar, atau tambahkan pelanggan baru terlebih dahulu sebelum memproses kasbon

---

## Panduan Cepat Alur Kerja Harian

### Pagi — Persiapan

- [ ] Periksa dasbor: ada stok yang perlu diisi ulang?
- [ ] Pastikan shift kerja hari ini sudah terkonfigurasi
- [ ] Pastikan printer struk berfungsi dengan mencetak struk uji

### Siang — Operasional

- [ ] Proses transaksi di halaman Kasir
- [ ] Catat stok masuk jika ada pengiriman dari supplier
- [ ] Catat kasbon baru atau pelunasan kasbon pelanggan

### Malam — Penutupan

- [ ] Tinjau ringkasan transaksi hari ini di Dasbor
- [ ] Catat pengeluaran operasional (listrik, gaji, dll.) di modul Pengeluaran
- [ ] Pastikan tidak ada stok yang di bawah batas minimum

---

*Dokumentasi ini dibuat berdasarkan audit kode sumber aplikasi MegaKasir. Untuk pertanyaan teknis, hubungi tim pengembang.*
