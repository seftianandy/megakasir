# Adaptive Web Design
## MegaKasir POS
Version : 1.0

---

# Tujuan

Menerapkan Adaptive Web Design pada aplikasi kasir MegaKasir sehingga:

- Desktop tetap mempertahankan workflow kasir POS.
- Tablet mendapatkan layout yang lebih nyaman.
- Mobile mempunyai tampilan khusus (bukan sekedar responsive desktop).
- Seluruh fitur tetap menggunakan codebase yang sama.
- Tetap memanfaatkan Filament 3 dan TailwindCSS.

Adaptive Design bukan berarti membuat aplikasi baru, tetapi memberikan UI berbeda sesuai ukuran perangkat.

---

# Referensi

Seluruh implementasi mengacu pada referensi berikut.

```
docs/
└── referensi/
    ├── halaman-kasir-mobile.html
    ├── pembayaran-kasir-mobile.html
    ├── halaman-kasir-mobile.png
    └── pembayaran-kasir-mobile.png
```

Referensi tersebut menjadi acuan visual.

Developer tidak diperbolehkan membuat desain baru tanpa persetujuan.

---

# Prinsip Adaptive Design

Desktop dan Mobile memiliki tujuan penggunaan yang berbeda.

## Desktop

Fokus utama:

- keyboard first
- transaksi cepat
- minim penggunaan mouse
- menampilkan informasi sebanyak mungkin

Layout tetap mempertahankan:

- sidebar pembayaran
- area keranjang besar
- shortcut keyboard
- panel informasi

---

## Mobile

Fokus utama:

- touch first
- satu tangan
- tombol besar
- card layout
- bottom navigation
- bottom sheet
- gesture friendly

Layout mobile mengikuti referensi HTML.

Tidak boleh menggunakan layout desktop yang diperkecil.

---

# Breakpoint

Gunakan breakpoint Tailwind.

| Device | Width |
|---------|------|
| Mobile | < 768px |
| Tablet | 768 - 1023px |
| Desktop | >= 1024px |

Implementasi:

```
hidden lg:block
block lg:hidden
md:
lg:
xl:
```

---

# Arsitektur Halaman Kasir

## Desktop

```
+----------------------------------------------------+
| Header                                             |
+----------------------------------------------------+

+-----------------------------+----------------------+
|                             |                      |
|                             |                      |
|                             |                      |
| Keranjang                    | Pembayaran          |
|                             |                      |
|                             |                      |
|                             |                      |
+-----------------------------+----------------------+
```

Layout tidak berubah.

---

## Mobile

Halaman dipecah menjadi dua screen.

### Screen 1

```
Header

Search

Quick Product

Cart

Bottom Summary

Bottom Navigation
```

---

### Screen 2

```
Header

Member

Voucher

PPN

Status

Metode Pembayaran

Nominal

Bottom Total

Bayar
```

Tidak menggunakan sidebar.

---

# Flow Mobile

Desktop

```
Kasir
 ↓
Tambah Produk
 ↓
Pembayaran
```

Mobile

```
Kasir

↓

Tambah Produk

↓

Tap Checkout

↓

Halaman Pembayaran

↓

Bayar
```

---

# Routing

Gunakan route yang sama.

Contoh:

```
/kasir
```

Controller menentukan layout berdasarkan breakpoint.

Tidak membuat route:

```
/mobile
/mobile/payment
```

---

# Struktur View

Disarankan.

```
resources/views/kasir/

components/

desktop/

mobile/

desktop/index.blade.php

desktop/payment-sidebar.blade.php

desktop/cart-table.blade.php

mobile/index.blade.php

mobile/cart-card.blade.php

mobile/product-card.blade.php

mobile/payment.blade.php

shared/
```

Komponen bisnis harus tetap digunakan bersama.

Yang berbeda hanya presentasi.

---

# Komponen yang Shared

Tetap digunakan di Desktop maupun Mobile.

- Product Search
- Cart Service
- Transaction Service
- Payment Service
- Voucher
- Member
- PPN
- Shortcut Logic
- Livewire State

Yang berubah hanya View.

---

# Teknologi

Framework:

- Laravel
- Filament 3
- Livewire
- AlpineJS
- TailwindCSS

Tidak menggunakan framework UI tambahan.

---

# Adaptasi Filament

Halaman kasir bukan halaman CRUD biasa.

Disarankan menggunakan:

```
Filament Page
```

dengan custom Blade.

```
KasirPage.php

↓

render()

↓

kasir/index.blade.php

↓

Desktop atau Mobile
```

Contoh:

```
@if($isMobile)
    @include('kasir.mobile.index')
@else
    @include('kasir.desktop.index')
@endif
```

---

# Deteksi Device

Gunakan breakpoint Tailwind sebagai prioritas.

Bukan User Agent.

Contoh:

Desktop

```
hidden lg:block
```

Mobile

```
block lg:hidden
```

Jika diperlukan server-side detection gunakan package yang mendukung, tetapi hanya untuk optimasi.

---

# Mapping Layout

## Desktop

Tetap seperti sekarang.

```
Header

Grand Total

Product Search

Cart

Sidebar Payment
```

---

## Mobile

Mengikuti referensi.

```
Header

Search

Horizontal Product

Cart Card

Bottom Checkout

Bottom Navigation
```

---

# Mapping Pembayaran

Desktop

```
Sidebar
```

Mobile

```
Halaman Baru
```

Referensi:

```
pembayaran-kasir-mobile.html
```

---

# Komponen yang Berubah

## Product Search

Desktop

```
Select besar
```

Mobile

```
Search Field
```

---

## Product

Desktop

```
Table
```

Mobile

```
Horizontal Card
```

---

## Keranjang

Desktop

```
Table
```

Mobile

```
Card
```

---

## Quantity

Desktop

```
Input Number
```

Mobile

```
Stepper (+ -)
```

---

## Payment

Desktop

```
Sidebar
```

Mobile

```
Full Screen
```

---

## Total

Desktop

```
Top
```

Mobile

```
Bottom Sticky
```

---

# Bottom Navigation

Mobile memiliki Bottom Navigation.

Contoh:

```
Beranda

Member

Pengaturan
```

Mengikuti referensi.

Desktop tidak memiliki Bottom Navigation.

---

# Sticky Checkout

Mobile memiliki sticky checkout.

```
Item

Total

Checkout
```

Selalu berada di bawah layar.

---

# Keyboard Shortcut

Desktop:

Tetap aktif.

```
F2

F4

F5

F8

F9

ALT + M

ALT + P
```

Mobile:

Dinonaktifkan.

Diganti menjadi tombol touch.

---

# Gesture

Mobile menggunakan:

- tap
- swipe
- scroll

Tidak menggunakan hover.

---

# Animasi

Gunakan transisi ringan.

```
duration-150

duration-200
```

Tidak menggunakan animasi berat.

---

# State Management

Seluruh state transaksi tetap berada pada Livewire.

Contoh:

```
Cart

↓

Livewire

↓

Desktop View

atau

↓

Mobile View
```

Tidak membuat state terpisah.

---

# Performance

Wajib:

- lazy render
- lazy image
- debounce search
- wire:key
- wire:loading

Hindari:

- DOM besar
- nested Livewire yang tidak perlu
- duplicate component

---

# Accessibility

Minimal:

- touch target 44px
- kontras cukup
- focus state
- ukuran font minimal 14px

---

# Tahapan Implementasi

## Tahap 1

- Refactor layout desktop menjadi komponen.
- Pisahkan business logic dari tampilan.

---

## Tahap 2

Buat komponen mobile:

- Header
- Product Card
- Cart Card
- Checkout Footer

---

## Tahap 3

Implementasi adaptive layout.

```
Desktop

↓

Desktop View

Mobile

↓

Mobile View
```

---

## Tahap 4

Implementasi halaman pembayaran mobile.

---

## Tahap 5

Testing.

- Desktop
- Tablet
- Mobile Android
- Mobile iPhone

---

# Checklist

## Desktop

- [x] Tidak berubah dari versi sekarang.
- [x] Shortcut tetap bekerja.
- [x] Sidebar pembayaran tetap.

---

## Mobile

- [x] Layout sesuai referensi.
- [x] Bottom Navigation.
- [x] Sticky Checkout.
- [x] Card Layout.
- [x] Fullscreen Payment.

---

## Shared

- [x] Logic transaksi tetap satu.
- [x] Tidak ada duplikasi service.
- [x] Tidak ada duplikasi query.
- [x] Livewire state tetap satu.
