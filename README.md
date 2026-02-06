# MegaKasir – Aplikasi POS Laravel Filament 3

MegaKasir adalah aplikasi **Point of Sale (POS)** berbasis **Laravel & Filament 3** yang dirancang untuk kebutuhan toko modern dengan sistem stok **FIFO (First In First Out)** dan pelaporan keuangan yang rapi serta akurat.

Aplikasi ini dikembangkan untuk mengatasi keterbatasan sistem kasir lama yang belum mendukung FIFO, HPP akurat, neraca, dan arus kas.

---

## 🚀 Fitur Utama

### 🧾 Transaksi
- Penjualan tunai
- Kasbon & cicilan
- Diskon item & diskon transaksi
- Pajak & pembulatan
- Multi metode pembayaran

### 📦 Stok & FIFO
- Stok masuk (pembelian)
- FIFO otomatis & manual
- Stok keluar non-transaksi
- Stok opname
- Mutasi stok lengkap

### 📊 Pelaporan
- Laporan penjualan berkala
- Laporan stok tersedia
- Mutasi stok
- HPP FIFO & laba kotor
- Dasar laporan neraca & arus kas

### 🧠 Dashboard
- Ringkasan penjualan
- Laba kotor berbasis FIFO
- Nilai persediaan
- Grafik tren penjualan & pengeluaran

### 🔐 Keamanan
- Role & permission menggunakan **Filament Shield**

---

## 🧰 Teknologi

- Laravel ^12
- Filament Admin ^3
- Livewire
- PostgreSQL (default)
- Filament Shield
- Maatwebsite Excel
- DomPDF

---

## 📋 Persyaratan Sistem

- PHP >= 8.2
- Composer
- PostgreSQL >= 13
- Ekstensi PHP:
  - pdo_pgsql
  - intl
  - mbstring
  - bcmath
  - xml
  - tokenizer

---

## ⚙️ Instalasi Pertama Kali

### 1️⃣ Clone Repository

```bash
git clone https://github.com/username/megakasir.git
cd megakasir
```

### 2️⃣ Install Dependency

```bash
composer install
```

### 3️⃣ Jalankan Command Install (RECOMMENDED)

```bash
php artisan pos:install --fresh --shield --optimize
```

### 🔁 Install Ulang / Reset Database

```bash
php artisan pos:install --fresh
```

### 🧪 Cara Pakai Command

| Kebutuhan              | Command                                               |
| ---------------------- | ----------------------------------------------------- |
| Install pertama        | `php artisan pos:install --fresh --shield --optimize` |
| Reset database         | `php artisan pos:install --fresh`                     |
| Setup permission ulang | `php artisan pos:install --shield`                    |
