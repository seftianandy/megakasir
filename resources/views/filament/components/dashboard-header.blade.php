@php
    $user = filament()->auth()->user();
    $name = $user?->name ?? 'Pengguna';
    $hour = now()->hour;

    if ($hour < 11) {
        $greeting = 'Selamat Pagi';
        $emoji = '🌅';
    } elseif ($hour < 15) {
        $greeting = 'Selamat Siang';
        $emoji = '☀️';
    } elseif ($hour < 18) {
        $greeting = 'Selamat Sore';
        $emoji = '🌤️';
    } else {
        $greeting = 'Selamat Malam';
        $emoji = '🌙';
    }

    $tanggal = now()->translatedFormat('l, d F Y');
    $bulan = now()->translatedFormat('F Y');
@endphp

<div style="
    margin-bottom: 24px;
    border-radius: 16px;
    background: linear-gradient(135deg, #018390 0%, #016d78 50%, #015560 100%);
    padding: 24px 28px;
    color: #ffffff;
    box-shadow: 0 10px 15px -3px rgba(0,0,0,.1), 0 4px 6px -4px rgba(0,0,0,.1);
    font-family: inherit;
">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;">
        {{-- Kiri: Avatar + Sapaan --}}
        <div style="display: flex; align-items: center; gap: 16px;">
            <div>
                <h2 style="margin: 0; font-size: 22px; font-weight: 700; letter-spacing: -0.02em; line-height: 1.3;">
                    {{ $emoji }} {{ $greeting }}, {{ $name }}!
                </h2>
                <p style="margin: 4px 0 0 0; font-size: 14px; color: rgba(255,255,255,0.7);">
                    📅 {{ $tanggal }}
                </p>
            </div>
        </div>

        {{-- Kanan: Badge Bulan --}}
        <div style="
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.15);
            border-radius: 12px;
            padding: 10px 16px;
        ">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 20px; height: 20px; color: rgba(255,255,255,0.8);">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
            </svg>
            <span style="font-size: 14px; font-weight: 500;">
                Periode: {{ $bulan }}
            </span>
        </div>
    </div>
</div>
