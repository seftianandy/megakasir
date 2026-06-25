<x-filament-widgets::widget>
    {{-- Grid container with gap between cards --}}
    <div style="
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        font-family: inherit;
    ">
        {{-- ============================================ --}}
        {{-- Card 1: Welcome Banner                       --}}
        {{-- ============================================ --}}
        <div style="
            border-radius: 16px;
            background: linear-gradient(135deg, #018390 0%, #016d78 50%, #015560 100%);
            padding: 22px 24px;
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 120px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,.07), 0 2px 4px -2px rgba(0,0,0,.05);
        ">
            <div style="font-size: 28px; margin-bottom: 4px;">{{ $emoji }}</div>
            <h2 style="margin: 0; font-size: 18px; font-weight: 700; letter-spacing: -0.02em; line-height: 1.3;">
                {{ $greeting }}, {{ $name }}!
            </h2>
            <p style="margin: 6px 0 0 0; font-size: 12px; color: rgba(255,255,255,0.65); line-height: 1.5;">
                {{ $tanggal }}
            </p>
            <p style="margin: 2px 0 0 0; font-size: 11px; color: rgba(255,255,255,0.5);">
                Periode: {{ $bulan }}
            </p>
        </div>

        {{-- ============================================ --}}
        {{-- Card 2: Mendekati Kadaluarsa                 --}}
        {{-- ============================================ --}}
        <a href="{{ $urlMendekati }}" style="
            display: flex;
            flex-direction: column;
            justify-content: center;
            border-radius: 16px;
            padding: 22px 24px;
            text-decoration: none;
            color: inherit;
            background: #ffffff;
            border: 1px solid rgba(0,0,0,.08);
            border-bottom: 3px solid #f59e0b;
            min-height: 120px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,.07), 0 2px 4px -2px rgba(0,0,0,.05);
            transition: background 0.15s;
        " onmouseover="this.style.background='#FFFBEB'" onmouseout="this.style.background='#ffffff'">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                <div style="
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    width: 36px;
                    height: 36px;
                    border-radius: 8px;
                    background: #FEF3C7;
                    flex-shrink: 0;
                ">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#d97706" style="width: 18px; height: 18px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <div style="font-size: 11px; font-weight: 600; color: #92400e; text-transform: uppercase; letter-spacing: 0.05em;">
                    Mendekati Kadaluarsa
                </div>
            </div>
            <div style="font-size: 30px; font-weight: 800; color: #b45309; line-height: 1;">
                {{ number_format($mendekati) }}
            </div>
            <div style="font-size: 11px; color: #a3a3a3; margin-top: 4px;">
                Kadaluarsa dalam ≤ 30 hari
            </div>
        </a>

        {{-- ============================================ --}}
        {{-- Card 3: Sudah Kadaluarsa                     --}}
        {{-- ============================================ --}}
        <a href="{{ $urlSudah }}" style="
            display: flex;
            flex-direction: column;
            justify-content: center;
            border-radius: 16px;
            padding: 22px 24px;
            text-decoration: none;
            color: inherit;
            background: #ffffff;
            border: 1px solid rgba(0,0,0,.08);
            border-bottom: 3px solid #ef4444;
            min-height: 120px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,.07), 0 2px 4px -2px rgba(0,0,0,.05);
            transition: background 0.15s;
        " onmouseover="this.style.background='#FEF2F2'" onmouseout="this.style.background='#ffffff'">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                <div style="
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    width: 36px;
                    height: 36px;
                    border-radius: 8px;
                    background: #FEE2E2;
                    flex-shrink: 0;
                ">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#dc2626" style="width: 18px; height: 18px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                    </svg>
                </div>
                <div style="font-size: 11px; font-weight: 600; color: #991b1b; text-transform: uppercase; letter-spacing: 0.05em;">
                    Sudah Kadaluarsa
                </div>
            </div>
            <div style="font-size: 30px; font-weight: 800; color: #dc2626; line-height: 1;">
                {{ number_format($sudah) }}
            </div>
            <div style="font-size: 11px; color: #a3a3a3; margin-top: 4px;">
                Perlu segera ditindaklanjuti
            </div>
        </a>
    </div>
</x-filament-widgets::widget>
<x-filament-widgets::widget>
    {{-- Single card with 3 equal columns --}}
    <div style="
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0,0,0,.07), 0 2px 4px -2px rgba(0,0,0,.05);
        border: 1px solid rgba(0,0,0,.08);
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        font-family: inherit;
    ">
        {{-- ============================================ --}}
        {{-- Column 1: Welcome Banner (as a "stat" card)  --}}
        {{-- ============================================ --}}
        <div style="
            background: linear-gradient(135deg, #018390 0%, #016d78 50%, #015560 100%);
            padding: 22px 24px;
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 120px;
        ">
            <div style="font-size: 28px; margin-bottom: 4px;">{{ $emoji }}</div>
            <h2 style="margin: 0; font-size: 18px; font-weight: 700; letter-spacing: -0.02em; line-height: 1.3;">
                {{ $greeting }}, {{ $name }}!
            </h2>
            <p style="margin: 6px 0 0 0; font-size: 12px; color: rgba(255,255,255,0.65); line-height: 1.5;">
                {{ $tanggal }}
            </p>
            <p style="margin: 2px 0 0 0; font-size: 11px; color: rgba(255,255,255,0.5);">
                Periode: {{ $bulan }}
            </p>
        </div>

        {{-- ============================================ --}}
        {{-- Column 2: Mendekati Kadaluarsa               --}}
        {{-- ============================================ --}}
        <a href="{{ $urlMendekati }}" style="
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 0;
            padding: 22px 24px;
            text-decoration: none;
            color: inherit;
            background: #ffffff;
            border-left: 1px solid rgba(0,0,0,.06);
            border-bottom: 3px solid #f59e0b;
            min-height: 120px;
            transition: background 0.15s;
        " onmouseover="this.style.background='#FFFBEB'" onmouseout="this.style.background='#ffffff'">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                <div style="
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    width: 36px;
                    height: 36px;
                    border-radius: 8px;
                    background: #FEF3C7;
                    flex-shrink: 0;
                ">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#d97706" style="width: 18px; height: 18px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <div style="font-size: 11px; font-weight: 600; color: #92400e; text-transform: uppercase; letter-spacing: 0.05em;">
                    Mendekati Kadaluarsa
                </div>
            </div>
            <div style="font-size: 30px; font-weight: 800; color: #b45309; line-height: 1;">
                {{ number_format($mendekati) }}
            </div>
            <div style="font-size: 11px; color: #a3a3a3; margin-top: 4px;">
                Kadaluarsa dalam ≤ 30 hari
            </div>
        </a>

        {{-- ============================================ --}}
        {{-- Column 3: Sudah Kadaluarsa                   --}}
        {{-- ============================================ --}}
        <a href="{{ $urlSudah }}" style="
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 0;
            padding: 22px 24px;
            text-decoration: none;
            color: inherit;
            background: #ffffff;
            border-left: 1px solid rgba(0,0,0,.06);
            border-bottom: 3px solid #ef4444;
            min-height: 120px;
            transition: background 0.15s;
        " onmouseover="this.style.background='#FEF2F2'" onmouseout="this.style.background='#ffffff'">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                <div style="
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    width: 36px;
                    height: 36px;
                    border-radius: 8px;
                    background: #FEE2E2;
                    flex-shrink: 0;
                ">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#dc2626" style="width: 18px; height: 18px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                    </svg>
                </div>
                <div style="font-size: 11px; font-weight: 600; color: #991b1b; text-transform: uppercase; letter-spacing: 0.05em;">
                    Sudah Kadaluarsa
                </div>
            </div>
            <div style="font-size: 30px; font-weight: 800; color: #dc2626; line-height: 1;">
                {{ number_format($sudah) }}
            </div>
            <div style="font-size: 11px; color: #a3a3a3; margin-top: 4px;">
                Perlu segera ditindaklanjuti
            </div>
        </a>
    </div>
</x-filament-widgets::widget>
<x-filament-widgets::widget>
    {{-- Card wrapper --}}
    <div style="
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0,0,0,.07), 0 2px 4px -2px rgba(0,0,0,.05);
        border: 1px solid rgba(0,0,0,.08);
        font-family: inherit;
    ">
        {{-- ============================================ --}}
        {{-- Welcome Banner (gradient header)             --}}
        {{-- ============================================ --}}
        <div style="
            background: linear-gradient(135deg, #018390 0%, #016d78 50%, #015560 100%);
            padding: 20px 24px;
            color: #ffffff;
        ">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
                <div>
                    <h2 style="margin: 0; font-size: 20px; font-weight: 700; letter-spacing: -0.02em; line-height: 1.3;">
                        {{ $emoji }} {{ $greeting }}, {{ $name }}!
                    </h2>
                    <p style="margin: 4px 0 0 0; font-size: 13px; color: rgba(255,255,255,0.7);">
                        📅 {{ $tanggal }} &nbsp;·&nbsp; Periode: {{ $bulan }}
                    </p>
                </div>
            </div>
        </div>

        {{-- ============================================ --}}
        {{-- Kadaluarsa Stats (below the banner)          --}}
        {{-- ============================================ --}}
        <div style="
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0;
            background: #ffffff;
        ">
            {{-- Mendekati Kadaluarsa --}}
            <a href="{{ $urlMendekati }}" style="
                display: flex;
                align-items: flex-start;
                gap: 14px;
                padding: 18px 22px;
                text-decoration: none;
                color: inherit;
                border-right: 1px solid rgba(0,0,0,.06);
                border-bottom: 3px solid #f59e0b;
                transition: background 0.15s;
            " onmouseover="this.style.background='#FFFBEB'" onmouseout="this.style.background='transparent'">
                <div style="
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    width: 42px;
                    height: 42px;
                    border-radius: 10px;
                    background: #FEF3C7;
                    flex-shrink: 0;
                ">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#d97706" style="width: 22px; height: 22px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <div>
                    <div style="font-size: 12px; font-weight: 600; color: #92400e; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 2px;">
                        Mendekati Kadaluarsa
                    </div>
                    <div style="font-size: 26px; font-weight: 800; color: #b45309; line-height: 1.1;">
                        {{ number_format($mendekati) }}
                    </div>
                    <div style="font-size: 11px; color: #a3a3a3; margin-top: 3px;">
                        Kadaluarsa dalam ≤ 30 hari
                    </div>
                </div>
            </a>

            {{-- Sudah Kadaluarsa --}}
            <a href="{{ $urlSudah }}" style="
                display: flex;
                align-items: flex-start;
                gap: 14px;
                padding: 18px 22px;
                text-decoration: none;
                color: inherit;
                border-bottom: 3px solid #ef4444;
                transition: background 0.15s;
            " onmouseover="this.style.background='#FEF2F2'" onmouseout="this.style.background='transparent'">
                <div style="
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    width: 42px;
                    height: 42px;
                    border-radius: 10px;
                    background: #FEE2E2;
                    flex-shrink: 0;
                ">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#dc2626" style="width: 22px; height: 22px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                    </svg>
                </div>
                <div>
                    <div style="font-size: 12px; font-weight: 600; color: #991b1b; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 2px;">
                        Sudah Kadaluarsa
                    </div>
                    <div style="font-size: 26px; font-weight: 800; color: #dc2626; line-height: 1.1;">
                        {{ number_format($sudah) }}
                    </div>
                    <div style="font-size: 11px; color: #a3a3a3; margin-top: 3px;">
                        Perlu segera ditindaklanjuti
                    </div>
                </div>
            </a>
        </div>
    </div>
</x-filament-widgets::widget>
