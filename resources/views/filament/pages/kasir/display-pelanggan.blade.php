<!DOCTYPE html>

<html class="h-full" lang="id"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Precision POS - Customer Display</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<!-- Tailwind Configuration -->
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "on-secondary": "#ffffff",
                    "background": "#f6fafe",
                    "surface-container-high": "#e4e9ed",
                    "on-error-container": "#93000a",
                    "outline": "#6f7979",
                    "on-tertiary-container": "#f9f9ff",
                    "surface": "#f6fafe",
                    "tertiary-fixed-dim": "#bcc7de",
                    "inverse-on-surface": "#edf1f5",
                    "surface-tint": "#19696a",
                    "on-background": "#171c1f",
                    "secondary": "#994700",
                    "surface-variant": "#dfe3e7",
                    "on-secondary-fixed-variant": "#743500",
                    "primary-container": "#347d7e",
                    "outline-variant": "#bec8c8",
                    "on-tertiary-fixed-variant": "#3c475a",
                    "on-primary": "#ffffff",
                    "on-primary-fixed": "#002020",
                    "primary-fixed": "#a8eff0",
                    "on-primary-fixed-variant": "#004f50",
                    "tertiary-container": "#687388",
                    "surface-container": "#eaeef2",
                    "primary-fixed-dim": "#8cd3d3",
                    "secondary-fixed-dim": "#ffb68a",
                    "on-error": "#ffffff",
                    "secondary-container": "#fd934c",
                    "on-primary-container": "#e0ffff",
                    "tertiary": "#505b6f",
                    "surface-container-highest": "#dfe3e7",
                    "on-surface": "#171c1f",
                    "on-secondary-fixed": "#321300",
                    "surface-container-lowest": "#ffffff",
                    "on-secondary-container": "#6c3000",
                    "error": "#ba1a1a",
                    "tertiary-fixed": "#d8e3fb",
                    "inverse-surface": "#2c3134",
                    "inverse-primary": "#8cd3d3",
                    "secondary-fixed": "#ffdbc8",
                    "surface-bright": "#f6fafe",
                    "primary": "#126465",
                    "error-container": "#ffdad6",
                    "surface-dim": "#d6dade",
                    "on-tertiary-fixed": "#111c2d",
                    "on-surface-variant": "#3f4948",
                    "surface-container-low": "#f0f4f8",
                    "on-tertiary": "#ffffff"
            },
            "borderRadius": {
                    "DEFAULT": "0.125rem",
                    "lg": "0.25rem",
                    "xl": "0.5rem",
                    "full": "0.75rem"
            },
            "spacing": {
                    "base": "4px",
                    "xs": "4px",
                    "md": "16px",
                    "gutter": "12px",
                    "sm": "8px",
                    "lg": "24px",
                    "sidebar-width": "280px"
            },
            "fontFamily": {
                    "label-bold": ["Inter"],
                    "body-sm": ["Inter"],
                    "body-md": ["Inter"],
                    "data-mono": ["JetBrains Mono"],
                    "display-total": ["Inter"],
                    "headline-sm": ["Inter"]
            },
            "fontSize": {
                    "label-bold": ["13px", {"lineHeight": "18px", "fontWeight": "600"}],
                    "body-sm": ["12px", {"lineHeight": "16px", "fontWeight": "400"}],
                    "body-md": ["14px", {"lineHeight": "20px", "fontWeight": "400"}],
                    "data-mono": ["14px", {"lineHeight": "20px", "fontWeight": "500"}],
                    "display-total": ["36px", {"lineHeight": "44px", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                    "headline-sm": ["18px", {"lineHeight": "24px", "fontWeight": "600"}]
            }
          },
        },
      }
    </script>
<style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f6fafe;
            overflow: hidden;
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
        .promo-gradient {
            background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0) 40%);
        }
        @keyframes flash-new {
            0%   { background-color: rgba(18, 100, 101, 0.15); }
            100% { background-color: transparent; }
        }
        .item-flash {
            animation: flash-new 1.2s ease-out forwards;
        }
    </style>
</head>
<body class="h-screen flex flex-col text-on-surface">
<!-- Top Navigation Bar -->
<header class="bg-surface border-b border-outline-variant flex justify-between items-center w-full px-md h-12 z-50">
<div class="flex items-center gap-sm">
<span class="font-headline-sm text-headline-sm font-bold text-primary">MegaKasir POS</span>
<span class="h-4 w-[1px] bg-outline-variant mx-2"></span>
<span class="font-label-bold text-label-bold text-on-surface-variant">Customer Display Mode</span>
</div>
<div class="flex items-center gap-md">
<div class="flex items-center gap-xs text-on-surface-variant">
<span class="material-symbols-outlined text-[20px]">calendar_today</span>
<span class="font-label-bold text-label-bold" id="current-date">-- --- ----</span>
</div>
<div class="flex items-center gap-xs text-on-surface-variant">
<span class="material-symbols-outlined text-[20px]">schedule</span>
<span class="font-label-bold text-label-bold" id="current-time">00:00:00</span>
</div>
</div>
</header>
<!-- Main Content Area -->
<main class="flex-1 flex overflow-hidden">
<!-- Left Panel: Promotion Area (65%) -->
<section class="w-[65%] h-full relative overflow-hidden bg-black">
@if($iklanVideo)
<video class="absolute inset-0 w-full h-full object-cover" src="{{ $iklanVideo->url }}" autoplay muted loop playsinline></video>
@elseif($iklanImages->isNotEmpty())
<div class="absolute inset-0" id="iklan-carousel">
@foreach($iklanImages as $index => $iklanImage)
<div class="iklan-slide absolute inset-0 w-full h-full bg-cover bg-center transition-opacity duration-1000 {{ $index === 0 ? 'opacity-100' : 'opacity-0' }}" style="background-image: url('{{ $iklanImage->url }}')"></div>
@endforeach
</div>
@if($iklanImages->count() > 1)
<div class="absolute bottom-md right-md flex gap-sm" id="iklan-dots">
@foreach($iklanImages as $index => $iklanImage)
<div class="h-2 {{ $index === 0 ? 'w-8 bg-white' : 'w-2 bg-white/40' }} rounded-full iklan-dot"></div>
@endforeach
</div>
@endif
@else
<div class="absolute inset-0 flex flex-col items-center justify-center text-white/40">
<span class="material-symbols-outlined text-[64px]">image</span>
<p class="font-body-md text-body-md mt-sm">Belum ada iklan yang diatur</p>
</div>
@endif
</section>
<!-- Right Panel: Transaction Details (35%) -->
<section class="w-[35%] h-full flex flex-col bg-surface-container-low border-l border-outline-variant">
<!-- Top Section: Total Belanja -->
<div class="p-lg bg-surface border-b border-outline-variant">
<p class="font-label-bold text-label-bold text-on-surface-variant uppercase tracking-widest mb-xs">TOTAL BELANJA</p>
<div class="flex justify-between items-baseline">
<span class="font-headline-sm text-headline-sm text-primary">Rp</span>
<span class="font-display-total text-[44px] text-primary transition-all duration-300" id="grand-total-display">0</span>
</div>
</div>
<!-- Middle Section: Scanned Items List -->
<div class="flex-1 flex flex-col overflow-hidden">
<div class="bg-surface-container-high px-md py-sm flex justify-between border-b border-outline-variant">
<span class="font-label-bold text-label-bold text-on-surface-variant w-1/2">PRODUK</span>
<span class="font-label-bold text-label-bold text-on-surface-variant w-1/6 text-center">QTY</span>
<span class="font-label-bold text-label-bold text-on-surface-variant w-1/3 text-right">SUBTOTAL</span>
</div>
<div class="flex-1 overflow-y-auto custom-scrollbar" id="items-list">
<!-- Items populated by JavaScript -->
<div class="h-full flex items-center justify-center" id="empty-cart-state">
<div class="text-center">
<span class="material-symbols-outlined text-[48px] text-on-surface-variant opacity-30">shopping_cart</span>
<p class="font-body-md text-body-md text-on-surface-variant opacity-50 mt-sm">Menunggu transaksi...</p>
</div>
</div>
</div>
</div>
<!-- Bottom Section: Payment Summary -->
<div class="bg-surface-container border-t border-outline-variant">
<div class="p-lg space-y-sm">
<div class="flex justify-between items-center">
<span class="font-body-md text-body-md text-on-surface-variant">Subtotal</span>
<span class="font-data-mono text-data-mono text-on-surface" id="subtotal-display">0</span>
</div>
<div class="flex justify-between items-center" id="diskon-row" style="display:none!important">
<span class="font-body-md text-body-md text-green-600" id="diskon-label">Diskon</span>
<span class="font-data-mono text-data-mono text-green-600" id="diskon-display">-0</span>
</div>
<div class="flex justify-between items-center" id="pajak-row" style="display:none!important">
<span class="font-body-md text-body-md text-orange-600" id="pajak-label">Pajak</span>
<span class="font-data-mono text-data-mono text-orange-600" id="pajak-display">+0</span>
</div>
<div class="pt-sm mt-sm border-t border-outline-variant flex justify-between items-center">
<span class="font-label-bold text-label-bold text-on-surface">Grand Total</span>
<span class="font-display-total text-[24px] text-primary" id="grand-total-summary">Rp 0</span>
</div>
</div>
<!-- Uang Diterima & Kembalian -->
<div class="px-lg pb-lg pt-sm border-t border-outline-variant" id="payment-received-section" style="display:none">
<div class="flex justify-between items-center mb-xs">
<span class="font-body-md text-body-md text-on-surface-variant">Uang Diterima</span>
<span class="font-data-mono text-data-mono font-semibold text-on-surface" id="uang-diterima-display">Rp 0</span>
</div>
<div class="flex justify-between items-center mt-sm">
<span class="font-label-bold text-label-bold text-on-surface" id="kembalian-label">Kembalian</span>
<span class="font-display-total text-[28px] text-primary" id="kembalian-display">Rp 0</span>
</div>
</div>
</div>
<!-- Footer Logo/Tagline -->
<div class="px-lg py-md bg-primary-container text-on-primary-container flex justify-between items-center shrink-0">
<div class="flex flex-col">
<span class="font-label-bold text-label-bold">Terima Kasih</span>
<span class="text-[10px] opacity-80 uppercase tracking-tighter">Silahkan periksa belanjaan Anda</span>
</div>
<span class="material-symbols-outlined text-[32px] opacity-40">shopping_bag</span>
</div>
</section>
</main>
<script>
        // Update Time and Date
        function updateDateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('id-ID', { hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' });
            document.getElementById('current-time').textContent = timeString;
            const options = { day: 'numeric', month: 'long', year: 'numeric' };
            document.getElementById('current-date').textContent = now.toLocaleDateString('id-ID', options);
        }
        setInterval(updateDateTime, 1000);
        updateDateTime();

        // ============================================
        // IKLAN CAROUSEL (hanya berjalan jika ada > 1 gambar aktif)
        // ============================================
        @if(!$iklanVideo && $iklanImages->count() > 1)
        (function() {
            const slides = document.querySelectorAll('.iklan-slide');
            const dots = document.querySelectorAll('.iklan-dot');
            let current = 0;

            setInterval(function() {
                slides[current].classList.remove('opacity-100');
                slides[current].classList.add('opacity-0');
                dots[current].classList.remove('w-8', 'bg-white');
                dots[current].classList.add('w-2', 'bg-white/40');

                current = (current + 1) % slides.length;

                slides[current].classList.remove('opacity-0');
                slides[current].classList.add('opacity-100');
                dots[current].classList.remove('w-2', 'bg-white/40');
                dots[current].classList.add('w-8', 'bg-white');
            }, 5000);
        })();
        @endif

        // ============================================
        // DISPLAY SYNC via BroadcastChannel
        // ============================================
        const kasirChannel = new BroadcastChannel('kasir-display');
        let prevItemCount = 0;

        function fmt(amount) {
            return Number(amount || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function esc(str) {
            return (str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        function updateDisplay(data) {
            // Grand total header
            document.getElementById('grand-total-display').textContent = fmt(data.grand_total);

            // Items list
            const listEl = document.getElementById('items-list');
            const emptyEl = document.getElementById('empty-cart-state');
            const cart = data.cart || [];

            if (cart.length === 0) {
                listEl.innerHTML = '';
                listEl.appendChild(emptyEl || createEmptyState());
            } else {
                const isNew = cart.length > prevItemCount;
                prevItemCount = cart.length;
                const reversed = [...cart].reverse();
                let html = '';
                reversed.forEach(function(item, idx) {
                    const isLatest = idx === 0 && isNew;
                    const rowBg = isLatest ? 'bg-[rgba(18,100,101,0.06)] border-l-4 border-l-[#126465]' : 'bg-surface-container-lowest';
                    const textColor = isLatest ? 'text-[#126465]' : 'text-on-surface';
                    const monoColor = isLatest ? 'text-[#126465]' : '';
                    const flashClass = isLatest ? 'item-flash' : '';
                    html += '<div class="px-md py-md flex items-center border-b border-outline-variant ' + rowBg + ' ' + flashClass + '">'
                        + '<div class="w-1/2">'
                        + '<p class="font-body-md text-body-md font-semibold ' + textColor + '">' + esc(item.nama) + '</p>'
                        + (item.diskon_qty > 0 ? '<p class="font-body-sm text-body-sm text-green-600">Diskon: -Rp ' + fmt(item.diskon_qty) + '</p>' : '')
                        + '</div>'
                        + '<div class="w-1/6 text-center"><span class="font-data-mono text-data-mono ' + monoColor + '">' + (item.jumlah || 0) + '</span></div>'
                        + '<div class="w-1/3 text-right"><span class="font-data-mono text-data-mono font-bold ' + monoColor + '">' + fmt(item.total) + '</span></div>'
                        + '</div>';
                });
                listEl.innerHTML = html;
                listEl.scrollTop = 0;
            }

            // Subtotal
            document.getElementById('subtotal-display').textContent = fmt(data.subtotal);

            // Diskon row
            const diskonRow = document.getElementById('diskon-row');
            if ((data.total_diskon || 0) > 0) {
                diskonRow.style.removeProperty('display');
                document.getElementById('diskon-label').textContent = 'Total Diskon';
                document.getElementById('diskon-display').textContent = '-' + fmt(data.total_diskon);
            } else {
                diskonRow.style.display = 'none';
            }

            // Pajak row
            const pajakRow = document.getElementById('pajak-row');
            if ((data.nilai_pajak || 0) > 0) {
                pajakRow.style.removeProperty('display');
                const pajakLabel = (data.pajak_nama || 'Pajak') + (data.pajak_persen ? ' (' + data.pajak_persen + '%)' : '');
                document.getElementById('pajak-label').textContent = pajakLabel;
                document.getElementById('pajak-display').textContent = '+' + fmt(data.nilai_pajak);
            } else {
                pajakRow.style.display = 'none';
            }

            // Grand total summary
            document.getElementById('grand-total-summary').textContent = 'Rp ' + fmt(data.grand_total);

            // Uang diterima & kembalian
            const paySection = document.getElementById('payment-received-section');
            const uangDibayar = data.uang_dibayar || 0;
            if (uangDibayar > 0) {
                paySection.style.removeProperty('display');
                document.getElementById('uang-diterima-display').textContent = 'Rp ' + fmt(uangDibayar);
                const isLunas = data.status_pembayaran === 'lunas';
                const kembalianValue = isLunas ? (data.kembalian || 0) : (data.sisa_pembayaran || 0);
                const kembalianEl = document.getElementById('kembalian-display');
                const kembalianLabel = document.getElementById('kembalian-label');
                kembalianLabel.textContent = isLunas ? 'Kembalian' : 'Kurang Bayar';
                kembalianEl.textContent = 'Rp ' + fmt(kembalianValue);
                kembalianEl.style.color = isLunas ? '#126465' : '#ba1a1a';
            } else {
                paySection.style.display = 'none';
            }
        }

        function createEmptyState() {
            const d = document.createElement('div');
            d.id = 'empty-cart-state';
            d.className = 'h-full flex items-center justify-center';
            d.innerHTML = '<div class="text-center"><span class="material-symbols-outlined text-[48px] text-on-surface-variant opacity-30">shopping_cart</span><p class="font-body-md text-body-md text-on-surface-variant opacity-50 mt-sm">Menunggu transaksi...</p></div>';
            return d;
        }

        kasirChannel.onmessage = function(event) {
            if (event.data && event.data.type === 'update') {
                updateDisplay(event.data);
            }
            if (event.data && event.data.type === 'pong') {
                updateDisplay(event.data);
            }
            if (event.data && event.data.type === 'iklan-updated') {
                // Sinyal dari halaman Pengaturan Iklan (tombol "Terapkan Iklan")
                // → langsung polling ulang tanpa menunggu interval 10 detik
                if (window.pollIklanNow) {
                    window.pollIklanNow();
                }
            }
        };

        // Minta data terbaru dari kasir saat display pertama dibuka
        // Kasir akan merespons dengan broadcast data saat ini
        setTimeout(function() {
            kasirChannel.postMessage({ type: 'ping' });
        }, 500);

        // ============================================
        // POLLING IKLAN — update tampilan iklan setiap 10 detik
        // tanpa perlu reload halaman
        // ============================================
        (function() {
            const iklanUrl = '{{ route("kasir.display-iklan") }}';
            let carouselTimer = null;
            let currentSlide = 0;
            let currentImages = [];

            const promoSection = document.querySelector('section.w-\\[65\\%\\]');

            function renderVideo(url) {
                if (carouselTimer) { clearInterval(carouselTimer); carouselTimer = null; }
                if (!promoSection) return;

                // Cek apakah video yang sama sudah tampil
                const existing = promoSection.querySelector('video');
                if (existing && existing.src === url) return;

                promoSection.innerHTML = '<video class="absolute inset-0 w-full h-full object-cover" src="' + url + '" autoplay muted loop playsinline></video>';
            }

            function renderCarousel(images) {
                if (!promoSection) return;

                // Bandingkan URL — jika sama persis, tidak perlu re-render
                const newUrls = images.map(i => i.url).join(',');
                if (newUrls === currentImages.join(',')) return;

                currentImages = images.map(i => i.url);
                currentSlide = 0;

                if (carouselTimer) { clearInterval(carouselTimer); carouselTimer = null; }

                if (images.length === 0) {
                    promoSection.innerHTML = '<div class="absolute inset-0 flex flex-col items-center justify-center text-white/40"><span class="material-symbols-outlined text-[64px]">image</span><p class="font-body-md text-body-md mt-sm">Belum ada iklan yang diatur</p></div>';
                    return;
                }

                let slidesHtml = '<div id="iklan-carousel">';
                images.forEach(function(img, idx) {
                    slidesHtml += '<div class="iklan-slide absolute inset-0 w-full h-full bg-cover bg-center transition-opacity duration-1000 ' + (idx === 0 ? 'opacity-100' : 'opacity-0') + '" style="background-image: url(\'' + img.url + '\')"></div>';
                });
                slidesHtml += '</div>';

                let dotsHtml = '';
                if (images.length > 1) {
                    dotsHtml = '<div class="absolute bottom-md right-md flex gap-sm" id="iklan-dots">';
                    images.forEach(function(_, idx) {
                        dotsHtml += '<div class="h-2 ' + (idx === 0 ? 'w-8 bg-white' : 'w-2 bg-white/40') + ' rounded-full iklan-dot"></div>';
                    });
                    dotsHtml += '</div>';
                }

                promoSection.innerHTML = slidesHtml + dotsHtml;

                if (images.length > 1) {
                    carouselTimer = setInterval(function() {
                        const slides = promoSection.querySelectorAll('.iklan-slide');
                        const dots = promoSection.querySelectorAll('.iklan-dot');
                        if (!slides.length) return;

                        slides[currentSlide].classList.remove('opacity-100');
                        slides[currentSlide].classList.add('opacity-0');
                        if (dots[currentSlide]) {
                            dots[currentSlide].classList.remove('w-8', 'bg-white');
                            dots[currentSlide].classList.add('w-2', 'bg-white/40');
                        }

                        currentSlide = (currentSlide + 1) % slides.length;

                        slides[currentSlide].classList.remove('opacity-0');
                        slides[currentSlide].classList.add('opacity-100');
                        if (dots[currentSlide]) {
                            dots[currentSlide].classList.remove('w-2', 'bg-white/40');
                            dots[currentSlide].classList.add('w-8', 'bg-white');
                        }
                    }, 5000);
                }
            }

            async function pollIklan() {
                try {
                    const res = await fetch(iklanUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!res.ok) return;
                    const data = await res.json();

                    if (data.video) {
                        renderVideo(data.video.url);
                    } else {
                        renderCarousel(data.images || []);
                    }
                } catch (e) {
                    // Abaikan error jaringan — coba lagi di interval berikutnya
                }
            }

            // Poll setiap 10 detik (fallback), plus bisa dipicu langsung
            // via BroadcastChannel saat tombol "Terapkan Iklan" ditekan
            window.pollIklanNow = pollIklan;
            setInterval(pollIklan, 10000);
        })();
    </script>
</body></html>
