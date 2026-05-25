# Panduan Penggunaan Aplikasi MegaKasir
### Sistem Point of Sale (POS) untuk Manajemen Bisnis Lengkap

---

> **Versi Dokumen:** 1.1  
> **Terakhir Diperbarui:** Mei 2026  
> **Platform:** Laravel + Filament Admin Panel

---

## Daftar Isi

1. [Pendahuluan](#1-pendahuluan)
2. [Manajemen Pengguna & Akses](#2-manajemen-pengguna--akses)
3. [Master Data & Data Produk](#3-master-data--data-produk)
   - 3.1 [Data Produk](#31-data-produk)
     - Kategori Produk
     - Satuan Produk
     - Produk (Eceran, Tiered, Jasa)
     - Log Perubahan Harga
   - 3.2 [Master Data](#32-master-data)
     - Supplier
     - Pelanggan
     - Metode Pembayaran
     - Pajak PPN
     - Shift Kerja
     - Kode Diskon
4. [Proses Transaksi Kasir](#4-proses-transaksi-kasir)
   - 4.1 [Alur Transaksi Penjualan](#41-alur-transaksi-penjualan)
   - 4.2 [Melihat Detail & Mengelola Transaksi](#42-melihat-detail--mengelola-transaksi)
   - 4.3 [Membatalkan Transaksi](#43-membatalkan-transaksi)
5. [Manajemen Stok](#5-manajemen-stok)
   - 5.1 [Stok Masuk](#51-stok-masuk)
   - 5.2 [Stok Keluar](#52-stok-keluar)
   - 5.3 [Penyesuaian Stok (Opname)](#53-penyesuaian-stok-opname)
6. [Keuangan](#6-keuangan)
   - 6.1 [Pemasukan](#61-pemasukan)
   - 6.2 [Pengeluaran](#62-pengeluaran)
   - 6.3 [Kasbon & Piutang Pelanggan](#63-kasbon--piutang-pelanggan)
7. [Laporan & Dasbor](#7-laporan--dasbor)
   - 7.1 [Dasbor Utama](#71-dasbor-utama)
   - 7.2 [Modul Pelaporan (Menu Laporan)](#72-modul-pelaporan-menu-laporan)
   - 7.3 [Tutup Buku Akhir Periode](#73-tutup-buku-akhir-periode)
8. [Pengaturan Sistem](#8-pengaturan-sistem)
   - 8.1 [Pengaturan Toko](#81-pengaturan-toko)
   - 8.2 [Pengaturan Printer (Terminal & Agent)](#82-pengaturan-printer-terminal--agent)
   - 8.3 [Setup Saldo Awal](#83-setup-saldo-awal)
   - 8.4 [Backup & Restore Data](#84-backup--restore-data)
9. [Troubleshooting](#9-troubleshooting)

---

## 1. Pendahuluan

**MegaKasir** adalah aplikasi kasir berbasis web yang dirancang untuk membantu pengelolaan bisnis ritel secara menyeluruh. Aplikasi ini mengintegrasikan seluruh proses operasional toko, mencakup:

- **Penjualan (POS)** — Proses transaksi dari pemilihan produk hingga cetak struk.
- **Inventaris & Stok** — Pencatatan stok masuk, keluar, dan penyesuaian fisik (opname) berbasis metode FIFO.
- **Keuangan** — Pencatatan pemasukan, pengeluaran operasional, kasbon, dan jurnal akuntansi double-entry otomatis.
- **Laporan Bisnis** — Dasbor real-time dan modul pelaporan lengkap (neraca, keuangan, buku besar).
- **Manajemen Akses** — Pengaturan hak akses pengguna menggunakan sistem peran (Role & Permission).

### Keunggulan Utama

| Fitur | Keterangan |
|-------|------------|
| **FIFO Otomatis** | Harga pokok penjualan (HPP) dihitung secara real-time berdasarkan batch stok yang masuk lebih dulu. |
| **Harga Fleksibel** | Mendukung harga reguler, harga eceran (dual pricing), diskon kuantitas (tiered), dan produk non-stok (jasa). |
| **Kasbon & Cicilan** | Transaksi kredit untuk pelanggan terdaftar dengan pelacakan sisa piutang dan pencatatan cicilan. |
| **Print Agent Hybrid** | Cetak struk instan melalui integrasi Local Print Agent (Terminal Print) dengan printer thermal USB atau Bluetooth. |
| **Akuntansi Otomatis** | Setiap transaksi (penjualan, stok masuk/keluar, kasbon, beban) otomatis menjurnal ke dalam Buku Besar. |

---

## 2. Manajemen Pengguna & Akses

Aplikasi menggunakan sistem **Role & Permission (Filament Shield)** yang membatasi akses menu sesuai dengan peran masing-masing pengguna.

### 2.1 Peran Umum yang Disarankan

| Peran | Akses Yang Diberikan |
|-------|---------------------|
| **Admin** | Akses penuh ke seluruh menu termasuk pengaturan sistem, manajemen peran, backup data, dan penghapusan data. |
| **Manager** | Melihat laporan bisnis, mengelola inventaris produk, mengontrol keuangan, tanpa hak menghapus data permanen. |
| **Kasir** | Hanya memiliki akses ke halaman POS (Kasir) untuk melayani transaksi penjualan harian. |
| **Staf Gudang** | Mengelola Stok Masuk, Stok Keluar, dan Penyesuaian Stok (Opname). |
| **Akuntan** | Mengakses menu Keuangan (Pemasukan, Pengeluaran), Buku Besar, Laporan Keuangan, Neraca, dan Tutup Buku. |

### 2.2 Cara Mengatur Role dan Pengguna

1. **Membuat/Mengubah Role**:
   - Buka menu **Pengaturan → Manajemen Peran (Roles)**.
   - Klik **+ Tambah Peran** atau edit peran yang sudah ada.
   - Masukkan nama peran, lalu centang izin (permission) yang sesuai (`view`, `create`, `update`, `delete`, dll.) per resource/halaman.
   - Klik **Simpan**.

2. **Menetapkan Peran ke Pengguna**:
   - Buka menu **Pengaturan → Pengguna (Users)**.
   - Klik pengguna yang ingin diubah, lalu pilih peran pada kolom **Roles**.
   - Klik **Simpan**.

---

## 3. Master Data & Data Produk

Sebelum melakukan transaksi, Anda harus melengkapi data referensi. Modul ini terbagi menjadi dua cluster utama: **Data Produk** dan **Master**.

### 3.1 Data Produk
Diakses melalui menu cluster **Data Produk**:

#### A. Kategori Produk
Mengelompokkan produk untuk kemudahan pencarian di kasir dan pembuatan laporan.
- **Cara Input**: Buka **Data Produk → Kategori Produk**, klik **+ Tambah Kategori**, isi Nama Kategori dan Keterangan, lalu klik **Simpan**.
- **Khusus Kategori Jasa**: Jika Anda membuat kategori dengan nama **"Jasa"** (case-insensitive), produk di dalam kategori ini akan diperlakukan sebagai item non-stok (jasa). Sistem tidak akan memotong stok atau menghitung HPP FIFO saat produk tersebut dijual.

#### B. Satuan Produk
Mendefinisikan satuan terkecil dan satuan paket produk (misal: `pcs`, `box`, `dus`, `kg`).
- **Cara Input**: Buka **Data Produk → Satuan Produk**, klik **+ Tambah Satuan**, isi nama satuan, lalu klik **Simpan**.

#### C. Produk
Mengelola detail barang yang dijual.
- **Cara Input**: Buka **Data Produk → Produk**, klik **+ Tambah Produk**, lengkapi form:
  - *Nama, Kategori, Satuan Dasar* (Wajib).
  - *Harga Beli & Harga Jual* (Wajib).
  - *Stok Awal & Stok Minimal* (Wajib).
  - *Kode Produk / Barcode* (Jika kosong, sistem akan membuatkan otomatis).
- **Fitur Harga Lanjutan**:
  - **Harga Eceran (Dual Pricing)**: Centang "Memiliki Harga Eceran" untuk mengatur produk yang dijual dalam unit paket sekaligus eceran (misal: 1 Dus isi 12 Pcs). Isi Satuan Paket, Satuan Eceran, Jumlah per Paket, Harga Paket, dan Harga per Eceran.
  - **Diskon Kuantitas (Tiered)**: Centang "Memiliki Diskon Kuantitas" untuk memberikan potongan harga otomatis jika pelanggan membeli dalam jumlah tertentu (misal: beli 10-20 pcs diskon Rp1.000 per pcs).
  - **Izinkan Kode Diskon**: Centang agar produk dapat dipotong nilainya menggunakan kode promo saat transaksi kasir.

#### D. Log Perubahan Harga
Sistem melacak histori harga beli dan jual produk secara otomatis.
- Setiap kali harga diubah di halaman Produk, data lama dan data baru beserta nama user yang mengubah dan waktu perubahan akan dicatat di menu **Data Produk → Log Perubahan Harga**. Laporan ini dapat diekspor ke Excel per periode.

---

### 3.2 Master Data
Diakses melalui menu cluster **Master**:

- **Supplier**: Mencatat data pemasok (Nama, Alamat, Telepon) untuk keperluan pencatatan Stok Masuk.
- **Pelanggan**: Mencatat nama, telepon, dan alamat pelanggan. Berguna untuk melacak pelanggan yang berbelanja secara kredit (Kasbon) beserta riwayat saldonya.
- **Metode Pembayaran**: Mengatur metode bayar yang diterima toko (contoh: Tunai, Transfer Mandiri, QRIS). Centang **"Apakah Tunai?"** hanya jika pembayaran menghasilkan uang kas fisik di toko (berpengaruh pada arus kas kasir).
- **Pajak PPN**: Mengatur tarif pajak aktif (misal: PPN 11%). Hanya diperbolehkan satu pajak aktif dalam satu periode berjalan.
- **Shift Kerja**: Menentukan jam operasional kasir (misal: Shift Pagi 08:00-16:00). Sistem mendukung shift yang melewati tengah malam.
- **Kode Diskon**: Membuat kupon diskon (nominal/persen) dengan ketentuan minimal pembelian dan batas maksimal penggunaan.

---

## 4. Proses Transaksi Kasir

Halaman **Kasir** adalah antarmuka POS utama tempat penjualan diproses.

### 4.1 Alur Transaksi Penjualan

1. **Pilih Shift**: Saat membuka halaman Kasir, sistem akan mendeteksi shift yang aktif berdasarkan jam saat ini. Jika tidak terdeteksi, pilih shift secara manual.
2. **Tambahkan Item**: 
   - *Scan Barcode*: Gunakan barcode scanner langsung untuk memasukkan produk ke keranjang.
   - *Cari Manual*: Ketik nama produk pada input pencarian, lalu klik produk yang sesuai.
3. **Sesuaikan Satuan & Qty**: Jika produk mendukung harga eceran, pilih tipe satuan yang dibeli (Paket / Eceran). Masukkan jumlah item. Diskon kuantitas akan diterapkan secara otomatis jika memenuhi syarat.
4. **Gunakan Kode Diskon** *(Opsional)*: Ketik kode promo pada kolom Kode Diskon, lalu klik **Terapkan**.
5. **Pilih Pelanggan** *(Wajib jika Kasbon)*: Cari pelanggan terdaftar atau klik **+ Tambah Pelanggan Baru** jika data belum ada.
6. **Metode & Status Bayar**:
   - Pilih metode pembayaran.
   - Pilih status pembayaran: **Lunas** atau **Kasbon** (Sisa tagihan akan masuk sebagai piutang pelanggan).
   - Masukkan nominal **Jumlah Bayar** (sistem menghitung uang kembalian).
7. **Proses & Cetak**: Klik tombol **Bayar / Proses Transaksi**. Sistem akan menyimpan transaksi dengan nomor nota unik, memotong stok berdasarkan metode FIFO (kecuali item Jasa), menjurnal transaksi secara otomatis, dan mencetak struk belanja.

---

### 4.2 Melihat Detail & Mengelola Transaksi

Untuk melihat transaksi yang sudah diproses, menerima pembayaran cicilan kasbon, atau membatalkan transaksi:
1. Buka menu **Pelaporan → Laporan Penjualan Harian** atau **Laporan Penjualan Berkala**.
2. Cari nota transaksi yang diinginkan, lalu klik tombol detail/aksi (berwarna biru) untuk membuka halaman **Detail Transaksi**.
3. Di halaman Detail Transaksi, Anda dapat melihat informasi lengkap mengenai:
   - Rincian produk yang dibeli, harga satuan, dan diskon.
   - Perhitungan HPP FIFO dan keuntungan transaksi (hanya untuk Admin/Manager).
   - Riwayat pembayaran kasbon/cicilan (jika ada).
   - Melakukan **Cetak Struk** ulang atau **Cetak Invoice**.

---

### 4.3 Membatalkan Transaksi

Jika terjadi kesalahan input atau retur penjualan setelah transaksi selesai diproses:
1. Masuk ke halaman **Detail Transaksi** (seperti langkah di atas).
2. Klik tombol **Batalkan Transaksi** di bagian atas halaman (hanya muncul jika status transaksi belum dibatalkan).
3. Masukkan **Alasan Pembatalan** pada form yang disediakan.
4. Konfirmasi tindakan. Sistem akan secara otomatis:
   - Mengubah status transaksi menjadi **Batal**.
   - Mengembalikan stok fisik produk ke gudang (kecuali item berkategori Jasa).
   - Mengembalikan sisa kuota kode diskon yang digunakan.
   - Membuat jurnal reversal otomatis untuk membalikkan catatan akuntansi transaksi tersebut.

---

## 5. Manajemen Stok

Stok produk diperbarui secara real-time oleh transaksi penjualan, stok masuk, stok keluar, dan penyesuaian stok. Pengelolaan stok diakses melalui cluster **Stok**.

### 5.1 Stok Masuk
Digunakan saat menerima barang baru dari supplier. Setiap entri stok masuk akan membentuk satu **batch FIFO** dengan harga beli tersendiri.
- **Cara Input**: Buka **Stok → Stok Masuk**, klik **+ Tambah Stok Masuk**. Pilih produk, jumlah, satuan, masukkan **Harga Beli** aktual per item, pilih supplier, dan tanggal masuk. Klik **Simpan**.
- **Efek Sistem**: Stok produk bertambah, batch FIFO baru terbentuk, dan pengeluaran pembelian otomatis dicatat di sistem keuangan beserta jurnal akuntansinya.

### 5.2 Stok Keluar
Digunakan untuk mencatat barang rusak, kadaluarsa, hilang, atau retur ke supplier (barang keluar non-penjualan).
- **Cara Input**: Buka **Stok → Stok Keluar**, klik **+ Tambah Stok Keluar**. Pilih produk, jumlah, tanggal keluar, dan isi keterangan alasan (misal: "Barang rusak di rak"). Klik **Simpan**.
- **Efek Sistem**: Stok berkurang secara FIFO dari batch tertua, dan nilai kerugian dicatat otomatis dalam beban keuangan.

### 5.3 Penyesuaian Stok (Opname)
Menyelaraskan stok sistem dengan hitungan fisik riil di gudang.
- **Cara Input**: Buka **Stok → Penyesuaian Stok**, klik **+ Tambah Penyesuaian**. Pilih produk, masukkan **Stok Fisik** yang dihitung secara manual, masukkan tanggal, dan keterangan. Klik **Simpan**.
- **Efek Sistem**: Sistem menghitung selisih secara otomatis. Jika stok fisik lebih banyak, sistem membuat Stok Masuk (penambahan). Jika stok fisik lebih sedikit, sistem membuat Stok Keluar (pengurangan). Data penyesuaian yang telah disimpan bersifat permanen dan tidak dapat diubah kembali.

---

## 6. Keuangan

Modul Keuangan mencatat arus uang masuk dan keluar non-penjualan serta pelunasan piutang pelanggan.

### 6.1 Pemasukan
Mencatat modal tambahan, bagi hasil investasi, pinjaman, atau pendapatan lain di luar penjualan produk.
- Buka **Keuangan → Pemasukan**, klik **+ Tambah Pemasukan**, isi tipe pemasukan, tanggal, jumlah, dan unggah foto bukti kwitansi jika diperlukan.

### 6.2 Pengeluaran
Mencatat beban operasional toko seperti biaya listrik, air, sewa gedung, gaji karyawan, dan ATK.
- Buka **Keuangan → Pengeluaran**, klik **+ Tambah Pengeluaran**, isi kategori beban, jumlah, tanggal, keterangan, dan lampiran bukti bayar.
- *Penting*: Jangan mencatat pembelian stok barang di sini karena transaksi pembelian barang sudah dicatat otomatis melalui menu Stok Masuk.

### 6.3 Kasbon & Piutang Pelanggan
Jika transaksi penjualan dicatat dengan status pembayaran **Kasbon**, sisa pembayaran akan dicatat sebagai piutang pelanggan.
- **Menerima Pembayaran Cicilan / Pelunasan**:
  - Buka menu **Keuangan → Pembayaran Kasbon**, klik **+ Tambah Pembayaran Kasbon**.
  - Pilih nama pelanggan atau cari nota transaksi yang berstatus kasbon.
  - Masukkan jumlah bayar, metode pembayaran yang digunakan, dan tanggal pembayaran. Klik **Simpan**.
  - *Alternatif*: Pencatatan cicilan juga bisa dilakukan langsung melalui tombol **Tambah Pembayaran** di halaman **Detail Transaksi** yang bersangkutan.
  - Sistem otomatis mengurangi saldo kasbon pelanggan dan memperbarui status transaksi menjadi **Lunas** jika total piutang telah terbayar penuh.

---

## 7. Laporan & Dasbor

### 7.1 Dasbor Utama
Halaman awal setelah login menampilkan ringkasan performa bisnis saat ini:
- **Ringkasan Transaksi Harian**: Total transaksi, nilai omzet penjualan, pengeluaran harian, dan laba kotor.
- **Widget Stok Minimal**: Menampilkan daftar produk yang stok fisiknya sudah berada di bawah batas minimal agar segera dilakukan pemesanan ulang (Stok Masuk).
- **Widget Bisnis Bulanan**: Menampilkan grafik omzet dan margin keuntungan berjalan.

### 7.2 Modul Pelaporan (Menu Laporan)
Modul pelaporan dapat diakses melalui cluster **Pelaporan**:
- **Laporan Penjualan Harian**: Rekap transaksi per tanggal tertentu, detail item terjual, beserta opsi ekspor data ke Excel.
- **Laporan Penjualan Berkala**: Laporan transaksi dalam rentang periode tertentu.
- **Laporan Keuntungan**: Menyajikan laba kotor bisnis (Omzet - HPP FIFO) per periode.
- **Laporan Stok Produk**: Melihat posisi nilai stok, sisa batch FIFO, dan total aset inventaris saat ini.
- **Laporan Neraca**: Menyajikan posisi aset (kas, persediaan, piutang) vs kewajiban & modal.
- **Laporan Keuangan (Laba Rugi)**: Menghitung Laba Kotor dikurangi Beban Pengeluaran Operasional untuk menghasilkan Laba Bersih Toko.
- **Buku Besar**: Rincian jurnal akuntansi double-entry dari seluruh transaksi yang terjadi di sistem.
- **Laporan Produk Terlaris**: Statistik produk dengan volume penjualan tertinggi untuk analisis tren pasar.

### 7.3 Tutup Buku Akhir Periode
Digunakan untuk mengunci pencatatan akuntansi pada akhir bulan atau tahun berjalan guna mencegah perubahan data transaksi masa lalu.
- Buka **Pelaporan → Tutup Buku**.
- Klik **+ Tutup Buku Baru**, pilih tanggal penutupan, lalu proses. Sistem akan memindahkan saldo berjalan ke saldo awal periode berikutnya secara otomatis.

---

## 8. Pengaturan Sistem

Modul ini diakses melalui cluster **Pengaturan**:

### 8.1 Pengaturan Toko
Mengatur profil bisnis yang akan dicetak pada struk belanja pelanggan.
- Buka **Pengaturan → Pengaturan Toko**, perbarui Nama Toko, Alamat, Telepon, Email, dan unggah Logo Toko. Klik **Simpan**.

### 8.2 Pengaturan Printer (Terminal & Agent)
MegaKasir menggunakan arsitektur hybrid untuk mencetak struk secara instan dari cloud ke printer thermal lokal.

#### Langkah 1: Daftarkan Terminal Print
1. Buka menu **Pengaturan → Terminal Print**.
2. Klik **+ Tambah Terminal**, masukkan data:
   - **Terminal ID**: ID unik untuk mengidentifikasi komputer/perangkat kasir tersebut.
   - **Nama Terminal**: Nama komputer kasir (misal: "Kasir Utama", "Kasir 2").
   - **URL Print Agent**: Alamat IP/lokal print agent (default: `http://localhost:6789`).
   - **API Key**: Token pengaman yang harus sama dengan yang diatur di file konfigurasi (.env) aplikasi Print Agent lokal.
   - **Printer Default**: Nama printer thermal di OS komputer tersebut (kosongkan jika ingin memakai default OS).
3. Klik **Simpan**.

#### Langkah 2: Koneksikan Browser Kasir
1. Buka menu **Pengaturan → Print Agent** pada browser komputer kasir yang sedang digunakan.
2. Pada dropdown **Nama Terminal**, pilih terminal yang telah didaftarkan pada Langkah 1.
3. Detail URL, API Key, dan nama printer akan otomatis termuat.
4. Klik **Simpan Konfigurasi**. Pengaturan ini akan tersimpan pada Local Storage browser kasir.
5. Klik **Test Koneksi** untuk mengecek status online Print Agent, dan klik **Test Print** untuk mencoba cetak struk percobaan.

---

### 8.3 Setup Saldo Awal
Jika baru pertama kali bermigrasi menggunakan MegaKasir, Anda wajib mengisi saldo awal kas keuangan dan jumlah awal stok persediaan.
- Akses menu **Setup Saldo Awal** pada menu navigasi utama, isi nominal kas di tangan dan nominal aset persediaan awal, lalu simpan agar neraca awal seimbang.

### 8.4 Backup & Restore Data
Mengamankan database MegaKasir untuk mengantisipasi kerusakan sistem.
- **Backup**: Buka **Pengaturan → Backup**, klik **Buat Backup** untuk membuat salinan database terbaru, lalu unduh file `.zip` hasil backup ke komputer lokal.
- **Restore**: Unggah kembali file `.zip` backup yang valid untuk mengembalikan kondisi data ke tanggal backup tersebut.

---

## 9. Troubleshooting

#### 1. Produk tidak muncul di halaman POS/Kasir
- *Penyebab*: Produk berstatus non-aktif atau stok habis (0).
- *Solusi*: Buka **Data Produk → Produk**, pastikan toggle "Aktif" menyala. Jika stok 0, buat dokumen **Stok Masuk** terlebih dahulu atau lakukan penyesuaian stok jika terdapat selisih fisik.

#### 2. Kode diskon tidak bisa digunakan saat transaksi
- *Penyebab*: Kode salah ketik, kuota habis, minimal belanja kurang, tanggal kupon tidak aktif, atau produk yang dibeli tidak diizinkan menggunakan diskon.
- *Solusi*: Periksa detail kupon di **Master → Kode Diskon**. Pastikan opsi "Izinkan Kode Diskon" pada detail barang di menu **Data Produk → Produk** sudah dicentang.

#### 3. Printer tidak merespons atau struk gagal cetak
- *Penyebab*: Aplikasi Print Agent lokal belum berjalan, kabel printer terputus, atau konfigurasi URL/API Key salah.
- *Solusi*: Pastikan aplikasi Print Agent di komputer kasir dalam posisi aktif. Masuk ke **Pengaturan → Print Agent**, lakukan **Test Koneksi** untuk memverifikasi sambungan browser ke print agent lokal.

#### 4. Kasbon pelanggan tidak berkurang setelah dicatat cicilan
- *Penyebab*: Jumlah nominal pembayaran cicilan diinput 0 atau terjadi kegagalan transaksi database.
- *Solusi*: Buka **Keuangan → Pembayaran Kasbon**, pastikan nominal transaksi pelunasan terinput dengan benar dan status pembayaran berhasil tersimpan.

---
*Dokumentasi MegaKasir POS System v1.1. Untuk bantuan teknis lebih lanjut, silakan hubungi tim IT Administrator.*
