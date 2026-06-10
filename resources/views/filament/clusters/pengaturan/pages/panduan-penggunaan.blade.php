<x-filament-panels::page>
<style>
    /* ===== FONT ===== */
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=DM+Mono:wght@400;500&display=swap');

    .panduan-wrap * { box-sizing: border-box; }

    .panduan-wrap {
        --brand: #0E9E75;
        --brand-light: #E6F7F2;
        --brand-dark: #0A7A5A;
        --text-primary: #111827;
        --text-secondary: #6B7280;
        --text-muted: #9CA3AF;
        --bg-page: #F8FAFC;
        --bg-card: #FFFFFF;
        --bg-card2: #F3F6FA;
        --border: #E5E9EF;
        --radius: 12px;
        --radius-sm: 8px;
        --shadow: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
        --font: 'Plus Jakarta Sans', sans-serif;
        --mono: 'DM Mono', monospace;
        font-family: var(--font);
        color: var(--text-primary);
        font-size: 14px;
        line-height: 1.6;
    }

    /* ===== LAYOUT ===== */
    .panduan-layout {
        display: flex;
        gap: 24px;
        align-items: flex-start;
    }

    /* ===== SIDEBAR ===== */
    .panduan-sidebar {
        width: 220px;
        flex-shrink: 0;
        position: sticky;
        top: 16px;
    }
    .panduan-sidebar-inner {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        overflow: hidden;
    }
    .panduan-sidebar-header {
        padding: 14px 16px;
        background: var(--brand);
        position: relative;
        overflow: hidden;
    }
    .panduan-sidebar-header::before {
        content: '';
        position: absolute;
        width: 70px; height: 70px;
        border-radius: 50%;
        background: rgba(255,255,255,0.08);
        top: -20px; right: -15px;
    }
    .panduan-sidebar-title {
        font-size: 13px;
        font-weight: 700;
        color: #fff;
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 2px;
    }
    .panduan-sidebar-sub {
        font-size: 11px;
        color: rgba(255,255,255,0.7);
    }
    .panduan-nav {
        padding: 8px;
    }
    .panduan-nav-label {
        font-size: 10px;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.8px;
        padding: 6px 6px 2px;
    }
    .panduan-nav-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 7px 10px;
        border-radius: var(--radius-sm);
        cursor: pointer;
        transition: all 0.15s ease;
        color: var(--text-secondary);
        font-size: 12px;
        font-weight: 500;
        text-decoration: none;
    }
    .panduan-nav-item:hover {
        background: var(--bg-card2);
        color: var(--text-primary);
    }
    .panduan-nav-item.active {
        background: var(--brand-light);
        color: var(--brand-dark);
        font-weight: 600;
    }
    .panduan-nav-item.active .panduan-nav-icon {
        background: var(--brand);
        color: #fff;
    }
    .panduan-nav-icon {
        width: 22px; height: 22px;
        border-radius: 5px;
        background: var(--bg-card2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        flex-shrink: 0;
        transition: all 0.15s;
    }
    .panduan-sidebar-tip {
        margin: 8px;
        padding: 10px;
        background: #FFFBEB;
        border: 1px solid #FDE68A;
        border-radius: var(--radius-sm);
        font-size: 11px;
        color: #92400E;
        line-height: 1.5;
    }
    .panduan-sidebar-tip strong {
        display: block;
        margin-bottom: 2px;
    }

    /* ===== MAIN CONTENT ===== */
    .panduan-main {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    /* ===== SECTION CARD ===== */
    .panduan-section {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        overflow: hidden;
    }
    .panduan-section-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        gap: 12px;
        background: linear-gradient(to right, var(--bg-card), var(--bg-card2));
    }
    .panduan-section-icon {
        width: 36px; height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }
    .panduan-section-title {
        font-size: 15px;
        font-weight: 700;
        color: var(--text-primary);
    }
    .panduan-section-desc {
        font-size: 12px;
        color: var(--text-secondary);
        margin-top: 1px;
    }
    .panduan-section-body {
        padding: 20px;
    }

    /* ===== FEATURE GRID ===== */
    .panduan-feature-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-bottom: 16px;
    }
    .panduan-feature-card {
        padding: 12px;
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        display: flex;
        gap: 10px;
        align-items: flex-start;
        background: var(--bg-card2);
        transition: all 0.15s;
    }
    .panduan-feature-card:hover {
        border-color: var(--brand);
        background: var(--brand-light);
    }
    .panduan-feature-icon { font-size: 18px; flex-shrink: 0; margin-top: 1px; }
    .panduan-feature-title { font-size: 12px; font-weight: 600; color: var(--text-primary); }
    .panduan-feature-desc { font-size: 11px; color: var(--text-secondary); margin-top: 2px; line-height: 1.5; }

    /* ===== HIGHLIGHT BOXES ===== */
    .panduan-highlight {
        border-radius: var(--radius-sm);
        padding: 14px 16px;
        margin-bottom: 16px;
    }
    .panduan-highlight-green { background: #F0FDF4; border: 1px solid #86EFAC; }
    .panduan-highlight-blue  { background: #EFF6FF; border: 1px solid #93C5FD; }

    /* ===== SETUP FLOW ===== */
    .panduan-setup-flow {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }
    .panduan-setup-step {
        display: flex;
        align-items: center;
        gap: 5px;
        background: var(--bg-card);
        border: 1px solid var(--border);
        padding: 4px 10px;
        border-radius: 99px;
        font-size: 11px;
        font-weight: 500;
        color: var(--text-primary);
    }
    .panduan-setup-num {
        width: 16px; height: 16px;
        background: var(--brand);
        color: #fff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 9px;
        font-weight: 700;
    }
    .panduan-setup-arrow { color: var(--text-muted); font-size: 11px; }

    /* ===== TABLE ===== */
    .panduan-table-wrap {
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        overflow: hidden;
        margin-bottom: 16px;
    }
    .panduan-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }
    .panduan-table th {
        background: var(--bg-card2);
        padding: 8px 12px;
        text-align: left;
        font-weight: 600;
        color: var(--text-secondary);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid var(--border);
    }
    .panduan-table td {
        padding: 9px 12px;
        border-bottom: 1px solid var(--border);
        color: var(--text-primary);
        vertical-align: top;
    }
    .panduan-table tr:last-child td { border-bottom: none; }
    .panduan-table tr:hover td { background: var(--bg-card2); }

    /* ===== BADGES ===== */
    .p-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 99px;
        font-size: 11px;
        font-weight: 600;
    }
    .p-badge-green  { background: #DCFCE7; color: #15803D; }
    .p-badge-blue   { background: #DBEAFE; color: #1D4ED8; }
    .p-badge-red    { background: #FEE2E2; color: #DC2626; }
    .p-badge-amber  { background: #FEF3C7; color: #D97706; }
    .p-badge-gray   { background: #F3F4F6; color: #374151; }
    .p-badge-purple { background: #F3E8FF; color: #7C3AED; }
    .p-badge-teal   { background: #CCFBF1; color: #0F766E; }

    /* ===== ALERT ===== */
    .p-alert {
        padding: 11px 14px;
        border-radius: var(--radius-sm);
        display: flex;
        gap: 10px;
        align-items: flex-start;
        font-size: 12px;
        line-height: 1.6;
        margin-bottom: 12px;
    }
    .p-alert:last-child { margin-bottom: 0; }
    .p-alert-icon { flex-shrink: 0; font-size: 14px; margin-top: 1px; }
    .p-alert-info    { background: #EFF6FF; border: 1px solid #BFDBFE; color: #1E40AF; }
    .p-alert-warn    { background: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; }
    .p-alert-success { background: #F0FDF4; border: 1px solid #BBF7D0; color: #166534; }
    .p-alert-danger  { background: #FFF1F2; border: 1px solid #FECDD3; color: #9F1239; }

    /* ===== STEP LIST (Kasir) ===== */
    .p-step-list { display: flex; flex-direction: column; gap: 0; }
    .p-step-item {
        display: flex;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid var(--border);
    }
    .p-step-item:last-child { border-bottom: none; }
    .p-step-num {
        width: 28px; height: 28px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
        flex-shrink: 0;
    }
    .p-step-title  { font-size: 13px; font-weight: 600; margin-bottom: 5px; }
    .p-step-items  { list-style: none; padding: 0; margin: 0; }
    .p-step-items li {
        font-size: 12px;
        color: var(--text-secondary);
        padding: 2px 0;
        display: flex;
        gap: 6px;
        align-items: flex-start;
    }
    .p-step-items li::before { content: '›'; color: var(--brand); font-weight: 700; flex-shrink: 0; }

    /* ===== NUMBERED LIST ===== */
    .p-ol { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 5px; }
    .p-ol li { display: flex; gap: 8px; font-size: 12px; align-items: flex-start; color: var(--text-secondary); }
    .p-ol-n {
        width: 18px; height: 18px;
        background: var(--brand-light);
        color: var(--brand-dark);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 10px; font-weight: 700;
        flex-shrink: 0; margin-top: 1px;
    }

    /* ===== GRID ===== */
    .p-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .p-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; }

    /* ===== SMALL CARD ===== */
    .p-card {
        padding: 14px;
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        background: var(--bg-card2);
    }
    .p-card-title {
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .p-card-label {
        font-size: 10px;
        color: var(--text-muted);
        font-weight: 400;
        display: block;
        margin-top: 2px;
        width: 100%;
    }

    /* ===== FACT ROWS ===== */
    .p-fact-row {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        font-size: 12px;
        padding: 6px 0;
        border-bottom: 1px solid var(--border);
    }
    .p-fact-row:last-child { border-bottom: none; }
    .p-fact-label {
        font-family: var(--mono);
        font-size: 11px;
        color: var(--text-muted);
        min-width: 80px;
        flex-shrink: 0;
    }

    /* ===== STOCK CARDS ===== */
    .p-stock-card { border-radius: var(--radius-sm); overflow: hidden; border: 1px solid var(--border); }
    .p-stock-card-header { padding: 10px 14px; display: flex; align-items: center; gap: 8px; border-bottom: 1px solid var(--border); }
    .p-stock-card-body { padding: 12px 14px; font-size: 12px; color: var(--text-secondary); line-height: 1.6; }
    .p-stock-card-footer { padding: 8px 14px; font-size: 11px; font-weight: 500; border-top: 1px solid var(--border); }
    .p-stock-list { list-style: none; padding: 0; margin: 6px 0 0; display: flex; flex-direction: column; gap: 2px; font-size: 11px; }
    .p-stock-list li::before { content: '• '; }

    /* ===== ACCORDION (Troubleshooting) ===== */
    .p-accordion {
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        margin-bottom: 8px;
        overflow: hidden;
    }
    .p-accordion-header {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px 14px;
        cursor: pointer;
        background: var(--bg-card);
        font-size: 13px;
        font-weight: 500;
        border: none;
        width: 100%;
        text-align: left;
        transition: background 0.15s;
    }
    .p-accordion-header:hover { background: var(--bg-card2); }
    .p-accordion-num {
        width: 24px; height: 24px;
        background: #FEF3C7;
        color: #D97706;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 11px; font-weight: 700;
        flex-shrink: 0;
    }
    .p-accordion-arrow { margin-left: auto; transition: transform 0.2s; color: var(--text-muted); font-size: 12px; }
    .p-accordion-body {
        border-top: 1px solid var(--border);
        background: var(--bg-card2);
        padding: 12px 14px;
        font-size: 12px;
        color: var(--text-secondary);
    }
    .p-accordion-solve-list { list-style: none; padding: 0; margin: 6px 0 0; display: flex; flex-direction: column; gap: 5px; }
    .p-accordion-solve-list li { display: flex; gap: 8px; align-items: flex-start; }
    .p-solve-num {
        width: 18px; height: 18px;
        background: var(--bg-card);
        border: 1px solid var(--border);
        color: var(--text-secondary);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 10px; font-weight: 600;
        flex-shrink: 0;
    }

    /* ===== DAILY CARDS ===== */
    .p-daily-card { border-radius: var(--radius-sm); padding: 14px; }
    .p-daily-title { font-size: 13px; font-weight: 700; margin-bottom: 10px; display: flex; align-items: center; gap: 6px; }
    .p-daily-item { display: flex; gap: 6px; font-size: 11px; padding: 3px 0; line-height: 1.5; align-items: flex-start; }
    .p-daily-item::before { content: '✓'; font-weight: 700; flex-shrink: 0; }

    /* ===== PERM CHIPS ===== */
    .p-perm-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    .p-perm-chip {
        font-family: var(--mono);
        font-size: 11px;
        padding: 3px 9px;
        background: var(--bg-card2);
        border: 1px solid var(--border);
        border-radius: 6px;
        color: var(--text-secondary);
    }

    /* ===== UTILITY ===== */
    .p-text   { font-size: 13px; color: var(--text-secondary); line-height: 1.7; margin-bottom: 16px; }
    .p-h3     { font-size: 13px; font-weight: 700; color: var(--text-primary); margin-bottom: 10px; }
    .p-code   { font-family: var(--mono); font-size: 11px; background: var(--bg-card2); padding: 1px 6px; border-radius: 4px; border: 1px solid var(--border); color: var(--brand-dark); }
    .p-divider { border: none; border-top: 1px solid var(--border); margin: 16px 0; }
    .p-mb-4  { margin-bottom: 4px; }
    .p-mb-8  { margin-bottom: 8px; }
    .p-mb-12 { margin-bottom: 12px; }
    .p-mb-16 { margin-bottom: 16px; }
    .p-footer { text-align: center; padding: 16px 0; font-size: 11px; color: var(--text-muted); }

    /* ===== LABA FORMULA ===== */
    .p-laba-chip {
        font-family: var(--mono);
        font-size: 11px;
        color: var(--brand-dark);
        background: var(--brand-light);
        padding: 2px 7px;
        border-radius: 4px;
        min-width: 90px;
        display: inline-block;
    }

    /* ===== STOCK SOURCE BAR ===== */
    .p-stock-source {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
        padding: 10px 12px;
        background: var(--bg-card2);
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        margin-bottom: 16px;
        font-size: 12px;
    }
    .p-stock-source-label {
        font-size: 10px;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.6px;
    }

    /* ===== RESPONSIVE ===== */
    @media (max-width: 768px) {
        .panduan-layout { flex-direction: column; }
        .panduan-sidebar { width: 100%; position: static; }
        .panduan-feature-grid,
        .p-grid-2,
        .p-grid-3 { grid-template-columns: 1fr; }
    }
</style>

<div class="panduan-wrap">
    <div class="panduan-layout">

        {{-- ===== SIDEBAR ===== --}}
        <aside class="panduan-sidebar">
            <div class="panduan-sidebar-inner">
                <div class="panduan-sidebar-header">
                    <div class="panduan-sidebar-title">
                        <span>📖</span> Daftar Isi
                    </div>
                    <div class="panduan-sidebar-sub">Panduan Penggunaan MegaKasir</div>
                </div>

                <div class="panduan-nav">
                    <div class="panduan-nav-label">Panduan</div>

                    @php
                        $navItems = [
                            ['id' => 'pendahuluan',     'icon' => 'ℹ',  'label' => 'Pendahuluan'],
                            ['id' => 'akses',           'icon' => '🔐', 'label' => 'Pengguna & Akses'],
                            ['id' => 'master-data',     'icon' => '🗂',  'label' => 'Master & Produk'],
                            ['id' => 'kasir',           'icon' => '🛒', 'label' => 'Proses Kasir'],
                            ['id' => 'stok',            'icon' => '📦', 'label' => 'Manajemen Stok'],
                            ['id' => 'keuangan',        'icon' => '💰', 'label' => 'Keuangan'],
                            ['id' => 'laporan',         'icon' => '📊', 'label' => 'Laporan & Dasbor'],
                            ['id' => 'pengaturan',      'icon' => '⚙',  'label' => 'Pengaturan Sistem'],
                            ['id' => 'troubleshooting', 'icon' => '🔧', 'label' => 'Troubleshooting'],
                            ['id' => 'harian',          'icon' => '📋', 'label' => 'Alur Harian'],
                        ];
                    @endphp

                    @foreach($navItems as $item)
                        <a href="#{{ $item['id'] }}" class="panduan-nav-item" onclick="setNavActive(this)">
                            <span class="panduan-nav-icon">{{ $item['icon'] }}</span>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>

                <div class="panduan-sidebar-tip">
                    <strong>💡 Tips Navigasi</strong>
                    Klik menu di atas untuk langsung menuju bagian yang diinginkan.
                </div>
            </div>
        </aside>

        {{-- ===== MAIN CONTENT ===== --}}
        <main class="panduan-main">

            {{-- ================================================================ --}}
            {{-- 1. PENDAHULUAN --}}
            {{-- ================================================================ --}}
            <section id="pendahuluan" class="panduan-section">
                <div class="panduan-section-header">
                    <div class="panduan-section-icon" style="background:#EFF6FF;">ℹ️</div>
                    <div>
                        <div class="panduan-section-title">1. Pendahuluan</div>
                        <div class="panduan-section-desc">Gambaran umum dan fitur utama MegaKasir</div>
                    </div>
                </div>
                <div class="panduan-section-body">
                    <p class="p-text">
                        <strong>MegaKasir</strong> adalah aplikasi kasir berbasis web yang dirancang untuk membantu
                        pengelolaan bisnis ritel secara menyeluruh — mulai dari transaksi kasir, inventaris, keuangan,
                        hingga laporan bisnis <em>real-time</em>.
                    </p>

                    <div class="panduan-feature-grid">
                        @php
                            $features = [
                                ['icon' => '🛒', 'title' => 'Penjualan',         'desc' => 'Proses transaksi dari pemilihan produk hingga cetak struk'],
                                ['icon' => '📦', 'title' => 'Inventaris',        'desc' => 'Pencatatan stok masuk, keluar, dan penyesuaian fisik (opname) berbasis FIFO'],
                                ['icon' => '💰', 'title' => 'Keuangan',          'desc' => 'Pemasukan, pengeluaran, kasbon, dan jurnal akuntansi otomatis'],
                                ['icon' => '📊', 'title' => 'Laporan',           'desc' => 'Dasbor bisnis real-time dan laporan periodik (laba rugi, neraca, buku besar)'],
                                ['icon' => '🔐', 'title' => 'Manajemen Akses',  'desc' => 'Hak akses per pengguna berdasarkan peran (role & permission)'],
                                ['icon' => '🖨',  'title' => 'Print Agent Hybrid','desc' => 'Cetak struk thermal lokal instan melalui setup Terminal Print'],
                            ];
                        @endphp
                        @foreach($features as $f)
                            <div class="panduan-feature-card">
                                <span class="panduan-feature-icon">{{ $f['icon'] }}</span>
                                <div>
                                    <div class="panduan-feature-title">{{ $f['title'] }}</div>
                                    <div class="panduan-feature-desc">{{ $f['desc'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="panduan-highlight panduan-highlight-green">
                        <div style="font-size:13px;font-weight:700;color:#15803D;margin-bottom:8px;">⭐ Keunggulan Utama</div>
                        <div class="p-grid-2">
                            @php
                                $unggulan = [
                                    ['FIFO Otomatis',       'HPP dihitung dari batch stok masuk tertua secara otomatis'],
                                    ['Harga Fleksibel',     'Dukungan harga eceran, paket, diskon kuantitas, dan kategori jasa'],
                                    ['Kasbon',              'Transaksi kredit dengan pelacakan pelunasan cicilan per pelanggan'],
                                    ['Akuntansi Otomatis',  'Setiap transaksi membuat jurnal double-entry secara otomatis'],
                                    ['Print Agent Hybrid',  'Cetak struk instan melalui integrasi Local Print Agent di komputer kasir'],
                                ];
                            @endphp
                            @foreach($unggulan as [$judul, $ket])
                                <div style="display:flex;gap:6px;font-size:12px;color:#166534;align-items:flex-start;">
                                    <span style="flex-shrink:0;margin-top:1px;">✓</span>
                                    <span><strong>{{ $judul }}</strong> — {{ $ket }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="panduan-highlight panduan-highlight-blue" style="margin-bottom:0;">
                        <div style="font-size:13px;font-weight:700;color:#1D4ED8;margin-bottom:10px;">🚀 Urutan Setup Pertama Kali</div>
                        <div class="panduan-setup-flow">
                            @php
                                $steps = ['Satuan Produk', 'Kategori Produk', 'Supplier', 'Produk', 'Pelanggan', 'Metode Pembayaran', 'Pajak PPN', 'Shift Kerja'];
                            @endphp
                            @foreach($steps as $i => $step)
                                <div class="panduan-setup-step">
                                    <span class="panduan-setup-num">{{ $i + 1 }}</span>
                                    {{ $step }}
                                </div>
                                @if($i < count($steps) - 1)
                                    <span class="panduan-setup-arrow">→</span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            {{-- ================================================================ --}}
            {{-- 2. PENGGUNA & AKSES --}}
            {{-- ================================================================ --}}
            <section id="akses" class="panduan-section">
                <div class="panduan-section-header">
                    <div class="panduan-section-icon" style="background:#FEF2F2;">🔐</div>
                    <div>
                        <div class="panduan-section-title">2. Manajemen Pengguna & Akses</div>
                        <div class="panduan-section-desc">Cara mengatur role dan izin (Filament Shield)</div>
                    </div>
                </div>
                <div class="panduan-section-body">
                    <p class="p-text">
                        Aplikasi menggunakan sistem <strong>Role &amp; Permission</strong> — setiap pengguna hanya
                        dapat mengakses menu sesuai wewenang yang ditetapkan admin.
                    </p>

                    <div class="p-h3">Peran Umum yang Disarankan</div>
                    <div class="panduan-table-wrap">
                        <table class="panduan-table">
                            <thead>
                                <tr>
                                    <th>Peran</th>
                                    <th>Akses yang Diberikan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $roles = [
                                        ['Admin',       'danger',  'Akses penuh ke seluruh menu termasuk pengaturan, terminal print, backup, dan penghapusan data'],
                                        ['Manager',     'warning', 'Laporan, inventaris, keuangan, perubahan harga — tanpa penghapusan data permanen'],
                                        ['Kasir',       'success', 'Hanya halaman Kasir (POS) untuk proses transaksi harian'],
                                        ['Staf Gudang', 'info',    'Mengelola Stok Masuk, Stok Keluar, dan Penyesuaian Stok (Opname)'],
                                        ['Akuntan',     'gray',    'Pemasukan, Pengeluaran, Pembayaran Kasbon, Buku Besar, dan Laporan Keuangan'],
                                    ];
                                @endphp
                                @foreach($roles as [$role, $color, $desc])
                                    <tr>
                                        <td><x-filament::badge color="{{ $color }}" size="sm">{{ $role }}</x-filament::badge></td>
                                        <td>{{ $desc }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="p-grid-2 p-mb-16">
                        <div class="p-card">
                            <div class="p-card-title">➕ Membuat Role Baru</div>
                            <ol class="p-ol">
                                @foreach(['Buka Pengaturan → Manajemen Peran (Roles)', 'Klik tombol + Tambah Peran', 'Isi nama role (contoh: kasir, manager)', 'Centang permission yang ingin diberikan', 'Klik Simpan'] as $i => $s)
                                    <li><span class="p-ol-n">{{ $i + 1 }}</span><span>{{ $s }}</span></li>
                                @endforeach
                            </ol>
                        </div>
                        <div class="p-card">
                            <div class="p-card-title">👤 Tetapkan Role ke Pengguna</div>
                            <ol class="p-ol">
                                @foreach(['Buka Pengaturan → Pengguna (Users)', 'Klik pengguna yang ingin diubah', 'Pada kolom Roles, pilih role yang sesuai', 'Klik Simpan'] as $i => $s)
                                    <li><span class="p-ol-n">{{ $i + 1 }}</span><span>{{ $s }}</span></li>
                                @endforeach
                            </ol>
                        </div>
                    </div>

                    <div class="p-h3" style="margin-bottom:8px;">Jenis Izin Tersedia per Modul</div>
                    <div class="p-perm-chips">
                        @foreach(['view — Melihat daftar', 'create — Membuat baru', 'update — Mengubah data', 'delete — Menghapus', 'restore — Memulihkan', 'forceDelete — Hapus permanen'] as $perm)
                            <span class="p-perm-chip">{{ $perm }}</span>
                        @endforeach
                    </div>

                    <div class="p-alert p-alert-warn" style="margin-bottom:0;">
                        <span class="p-alert-icon">💡</span>
                        <span>Untuk keamanan, satu pengguna sebaiknya hanya memiliki <strong>satu role</strong>. Pengguna boleh memiliki lebih dari satu role hanya jika benar-benar diperlukan.</span>
                    </div>
                </div>
            </section>

            {{-- ================================================================ --}}
            {{-- 3. MASTER & PRODUK --}}
            {{-- ================================================================ --}}
            <section id="master-data" class="panduan-section">
                <div class="panduan-section-header">
                    <div class="panduan-section-icon" style="background:#F0FDF4;">🗂</div>
                    <div>
                        <div class="panduan-section-title">3. Master Data &amp; Data Produk</div>
                        <div class="panduan-section-desc">Produk, Kategori, Pelanggan, dan data referensi lainnya</div>
                    </div>
                </div>
                <div class="panduan-section-body">

                    {{-- A: Kategori & Satuan --}}
                    <div class="p-h3">A. Data Produk (Cluster Data Produk)</div>
                    <div class="p-grid-2 p-mb-16">
                        <div class="p-card">
                            <div class="p-card-title">📁 Kategori Produk <span class="p-card-label">Data Produk → Kategori Produk</span></div>
                            <p style="font-size:12px;color:var(--text-secondary);">Mengelompokkan produk agar mudah dicari. Jika membuat kategori bernama <strong>"Jasa"</strong> (case-insensitive), produk di dalam kategori tersebut tidak memotong stok dan tidak dihitung HPP FIFO saat terjual.</p>
                        </div>
                        <div class="p-card">
                            <div class="p-card-title">📏 Satuan Produk <span class="p-card-label">Data Produk → Satuan Produk</span></div>
                            <p style="font-size:12px;color:var(--text-secondary);">Mendefinisikan satuan ukur (pcs, box, kg, lusin, dll). Buat satuan terkecil (pcs) terlebih dahulu — digunakan sebagai dasar FIFO.</p>
                        </div>
                    </div>

                    <hr class="p-divider">

                    {{-- B: Produk --}}
                    <div class="p-h3">B. Produk <span style="font-size:11px;font-weight:400;color:var(--text-muted);">Lokasi: <code class="p-code">Data Produk → Produk</code></span></div>
                    <div class="panduan-table-wrap p-mb-16">
                        <table class="panduan-table">
                            <thead>
                                <tr>
                                    <th>Field</th>
                                    <th>Keterangan</th>
                                    <th>Wajib?</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $fields = [
                                        ['Nama Produk',         'Nama lengkap produk',                                'Ya'],
                                        ['Kategori Produk',     'Pilih dari daftar kategori yang tersedia',           'Ya'],
                                        ['Satuan Produk',       'Satuan dasar (satuan terkecil)',                     'Ya'],
                                        ['Harga Beli',          'Harga perolehan dari supplier',                     'Ya'],
                                        ['Harga Jual',          'Harga reguler yang ditampilkan di kasir',            'Ya'],
                                        ['Stok',                'Jumlah awal (isi 0 jika belum ada stok)',            'Ya'],
                                        ['Stok Minimal',        'Batas minimum sebelum peringatan muncul',           'Ya'],
                                        ['Kode Produk/Barcode', 'Jika kosong, sistem membuat otomatis',              'Tidak'],
                                        ['Supplier',            'Pilih supplier utama produk ini',                   'Tidak'],
                                        ['Gambar',              'Foto produk (JPG/PNG)',                              'Tidak'],
                                    ];
                                @endphp
                                @foreach($fields as [$field, $ket, $wajib])
                                    <tr>
                                        <td><code class="p-code">{{ $field }}</code></td>
                                        <td>{{ $ket }}</td>
                                        <td>
                                            @if($wajib === 'Ya')
                                                <span class="p-badge p-badge-red">Ya</span>
                                            @else
                                                <span class="p-badge p-badge-gray">Opsional</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="p-grid-2 p-mb-16">
                        <div style="padding:12px;border:1px solid #BFDBFE;border-radius:var(--radius-sm);background:#EFF6FF;">
                            <div style="font-size:12px;font-weight:600;color:#1D4ED8;margin-bottom:6px;">💎 Harga Eceran (Dual Pricing)</div>
                            <p style="font-size:12px;color:#1E40AF;line-height:1.6;">Untuk produk yang dijual dalam dua satuan (mis. kardus & pcs). Aktifkan <em>Memiliki Harga Eceran</em> lalu isi satuan, jumlah per paket, dan harga masing-masing.</p>
                        </div>
                        <div style="padding:12px;border:1px solid #DDD6FE;border-radius:var(--radius-sm);background:#F5F3FF;">
                            <div style="font-size:12px;font-weight:600;color:#6D28D9;margin-bottom:6px;">📉 Diskon Kuantitas (Tiered)</div>
                            <p style="font-size:12px;color:#5B21B6;line-height:1.6;">Diskon otomatis saat beli dalam jumlah tertentu. Aktifkan <em>Memiliki Diskon Kuantitas</em> lalu tambahkan baris diskon dengan min qty, max qty, tipe, dan nilai.</p>
                        </div>
                        <div style="padding:12px;border:1px solid #BBF7D0;border-radius:var(--radius-sm);background:#F0FDF4;">
                            <div style="font-size:12px;font-weight:600;color:#166534;margin-bottom:6px;">🛠 Kategori Jasa (Tanpa Stok)</div>
                            <p style="font-size:12px;color:#166534;line-height:1.6;">Untuk item jasa (mis. ongkos kirim, jasa servis, instalasi). Buat kategori bernama <strong>Jasa</strong>. Produk di kategori ini tidak memotong stok sistem dan tidak menggunakan perhitungan FIFO.</p>
                        </div>
                        <div style="padding:12px;border:1px solid #FDE68A;border-radius:var(--radius-sm);background:#FFFBEB;">
                            <div style="font-size:12px;font-weight:600;color:#92400E;margin-bottom:6px;">📝 Log Perubahan Harga</div>
                            <p style="font-size:12px;color:#92400E;line-height:1.6;">Dapat diakses di <em>Data Produk → Log Perubahan Harga</em>. Sistem mencatat otomatis riwayat harga jual produk setiap kali terjadi perubahan harga, pencatatannya meliputi harga lama, harga baru, tanggal perubahan, dan user pelaksana.</p>
                        </div>
                    </div>

                    <div class="p-alert p-alert-warn p-mb-16">
                        <span class="p-alert-icon">💡</span>
                        <span>Gunakan fitur <strong>Import Excel</strong> untuk menambahkan banyak produk sekaligus. Unduh template dari halaman produk, isi data, lalu unggah kembali.</span>
                    </div>

                    <hr class="p-divider">

                    {{-- C: Data Referensi --}}
                    <div class="p-h3">C. Data Master (Cluster Master)</div>
                    <div class="p-grid-2">
                        @php
                            $masterCards = [
                                [
                                    'icon'   => '👥',
                                    'title'  => 'Pelanggan',
                                    'lokasi' => 'Master → Pelanggan',
                                    'rows'   => [['Nama', 'Nama lengkap pelanggan'], ['Telepon', 'No. HP untuk tagihan'], ['Saldo Kasbon', 'Diisi otomatis oleh sistem']],
                                ],
                                [
                                    'icon'   => '💳',
                                    'title'  => 'Metode Pembayaran',
                                    'lokasi' => 'Master → Metode Pembayaran',
                                    'rows'   => [['Nama Metode', 'Tunai, Transfer, QRIS, dll.'], ['Aktif', 'Aktifkan/nonaktifkan'], ['Apakah Tunai?', 'Mempengaruhi laporan arus kas']],
                                ],
                                [
                                    'icon'   => '🧾',
                                    'title'  => 'Pajak PPN',
                                    'lokasi' => 'Master → Pajak PPN',
                                    'rows'   => [['Nama', 'Contoh: PPN 11%'], ['Persen', 'Masukkan angka (mis. 11)'], ['Aktif', 'Hanya satu pajak boleh aktif']],
                                ],
                                [
                                    'icon'   => '⏰',
                                    'title'  => 'Shift Kerja',
                                    'lokasi' => 'Master → Shift Kerja',
                                    'rows'   => [['Nama Shift', 'Pagi, Siang, Malam'], ['Jam', 'Format HH:MM'], ['Catatan', 'Mendukung shift melewati tengah malam']],
                                ],
                                [
                                    'icon'   => '🏷',
                                    'title'  => 'Kode Diskon',
                                    'lokasi' => 'Master → Kode Diskon',
                                    'rows'   => [['Kode', 'Unik (mis. LEBARAN2026)'], ['Tipe', 'Persen atau Nominal'], ['Berlaku', 'Produk harus diaktifkan izin diskon']],
                                ],
                                [
                                    'icon'   => '🚚',
                                    'title'  => 'Supplier',
                                    'lokasi' => 'Master → Supplier',
                                    'rows'   => [['Nama Supplier', 'Nama lengkap supplier'], ['Alamat & Telepon', 'Kontak supplier'], ['Keterangan', 'Catatan tambahan']],
                                ],
                            ];
                        @endphp
                        @foreach($masterCards as $card)
                            <div class="p-card">
                                <div class="p-card-title">{{ $card['icon'] }} {{ $card['title'] }} <span class="p-card-label">{{ $card['lokasi'] }}</span></div>
                                @foreach($card['rows'] as [$label, $val])
                                    <div class="p-fact-row">
                                        <span class="p-fact-label">{{ $label }}</span>
                                        <span>{{ $val }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- ================================================================ --}}
            {{-- 4. PROSES KASIR --}}
            {{-- ================================================================ --}}
            <section id="kasir" class="panduan-section">
                <div class="panduan-section-header">
                    <div class="panduan-section-icon" style="background:#EFF6FF;">🛒</div>
                    <div>
                        <div class="panduan-section-title">4. Proses Transaksi Kasir</div>
                        <div class="panduan-section-desc">Langkah penjualan dari awal hingga cetak struk</div>
                    </div>
                </div>
                <div class="panduan-section-body">
                    <div class="p-step-list">
                        @php
                            $kasirSteps = [
                                ['num' => '1', 'bg' => '#DBEAFE', 'col' => '#1D4ED8', 'title' => 'Buka Halaman Kasir & Pilih Shift', 'badge' => null, 'items' => ['Klik menu Kasir di navigasi utama', 'Sistem otomatis mendeteksi shift kerja yang sedang berjalan', 'Jika tidak terdeteksi, pilih shift secara manual dari dropdown']],
                                ['num' => '2', 'bg' => '#DCFCE7', 'col' => '#15803D', 'title' => 'Tambahkan Produk ke Keranjang', 'badge' => null, 'items' => ['Scan Barcode: arahkan scanner — produk otomatis masuk', 'Cari Manual: ketik nama/kode produk → pilih dari saran', 'Jika ada harga eceran: pilih tipe satuan (Paket/Eceran)', 'Diskon kuantitas berlaku otomatis saat qty memenuhi syarat']],
                                ['num' => '3', 'bg' => '#F3E8FF', 'col' => '#7C3AED', 'title' => 'Masukkan Kode Diskon', 'badge' => 'Opsional', 'items' => ['Klik kolom Kode Diskon dan ketik kode promo', 'Klik Terapkan — sistem memvalidasi otomatis', 'Potongan ditampilkan di ringkasan total jika valid']],
                                ['num' => '4', 'bg' => '#FEF3C7', 'col' => '#D97706', 'title' => 'Pilih Pelanggan', 'badge' => 'Wajib untuk Kasbon', 'items' => ['Transaksi tunai tanpa data pelanggan: langkah ini bisa dilewati', 'Transaksi kasbon (kredit): wajib pilih pelanggan terdaftar', 'Pelanggan baru: klik + Tambah Pelanggan Baru']],
                                ['num' => '5', 'bg' => '#FEE2E2', 'col' => '#DC2626', 'title' => 'Pilih Pembayaran & Status', 'badge' => null, 'items' => ['Pilih Metode Pembayaran (Tunai, Transfer, QRIS, dll.)', 'Pilih Status: Lunas (bayar penuh) atau Kasbon (bayar nanti)', 'Masukkan Jumlah Bayar — kembalian dihitung otomatis']],
                                ['num' => '6', 'bg' => '#F3F4F6', 'col' => '#374151', 'title' => 'Proses & Cetak Struk', 'badge' => null, 'items' => ['Periksa Grand Total, lalu klik Bayar / Proses Transaksi', 'Nomor nota unik terbuat otomatis (format: TRX/YYYYMMDD/XXXX)', 'Struk langsung dicetak ke printer yang terkonfigurasi', 'Klik Cetak Ulang jika struk perlu dicetak lagi']],
                            ];
                        @endphp
                        @foreach($kasirSteps as $step)
                            <div class="p-step-item">
                                <div class="p-step-num" style="background:{{ $step['bg'] }};color:{{ $step['col'] }};">{{ $step['num'] }}</div>
                                <div style="flex:1;">
                                    <div class="p-step-title">
                                        {{ $step['title'] }}
                                        @if($step['badge'])
                                            <span class="p-badge {{ $step['badge'] === 'Opsional' ? 'p-badge-gray' : 'p-badge-red' }}" style="font-size:10px;margin-left:4px;">{{ $step['badge'] }}</span>
                                        @endif
                                    </div>
                                    <ul class="p-step-items">
                                        @foreach($step['items'] as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="p-alert p-alert-info" style="margin-top:16px;">
                        <span class="p-alert-icon">⚡</span>
                        <div>
                            <strong>Yang terjadi saat transaksi berhasil:</strong>
                            <div style="margin-top:4px;display:grid;grid-template-columns:1fr 1fr;gap:3px;font-size:12px;">
                                <span>• Stok berkurang otomatis (metode FIFO)</span>
                                <span>• HPP dihitung dari batch stok tertua</span>
                                <span>• Jurnal akuntansi double-entry dibuat</span>
                                <span>• Struk dicetak ke printer terkonfigurasi</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-alert p-alert-danger" style="margin-bottom:0;">
                        <span class="p-alert-icon">❌</span>
                        <span>Untuk <strong>membatalkan transaksi</strong>: buka menu <strong>Pelaporan</strong> → Laporan Penjualan Harian atau Laporan Penjualan Berkala → klik baris transaksi/ikon detail (biru) → klik <strong>Batalkan Transaksi</strong> pada halaman Detail Transaksi. Stok akan dikembalikan otomatis (kecuali item Jasa) dan jurnal reversal dibuat.</span>
                    </div>
                </div>
            </section>

            {{-- ================================================================ --}}
            {{-- 5. MANAJEMEN STOK --}}
            {{-- ================================================================ --}}
            <section id="stok" class="panduan-section">
                <div class="panduan-section-header">
                    <div class="panduan-section-icon" style="background:#FFFBEB;">📦</div>
                    <div>
                        <div class="panduan-section-title">5. Manajemen Stok</div>
                        <div class="panduan-section-desc">Stok Masuk, Stok Keluar, dan Penyesuaian (Opname)</div>
                    </div>
                </div>
                <div class="panduan-section-body">
                    <div class="p-stock-source">
                        <span class="p-stock-source-label">Sumber Perubahan Stok:</span>
                        <span class="p-badge p-badge-green">📥 Stok Masuk → bertambah</span>
                        <span class="p-badge p-badge-red">🛒 Penjualan → berkurang</span>
                        <span class="p-badge p-badge-red">📤 Stok Keluar → berkurang</span>
                        <span class="p-badge p-badge-blue">📋 Opname → menyesuaikan selisih</span>
                    </div>

                    <div class="p-grid-3">
                        {{-- Stok Masuk --}}
                        <div class="p-stock-card">
                            <div class="p-stock-card-header" style="background:#F0FDF4;border-bottom:1px solid #BBF7D0;">
                                <span style="font-size:18px;">📥</span>
                                <div>
                                    <div style="font-size:13px;font-weight:700;color:#15803D;">Stok Masuk</div>
                                    <div style="font-size:11px;color:#16A34A;">Pembelian dari supplier</div>
                                </div>
                            </div>
                            <div class="p-stock-card-body">
                                Mencatat pembelian barang dari supplier. Membentuk <strong>batch FIFO</strong> dengan harga beli tersendiri.
                                <ul class="p-stock-list">
                                    @foreach(['Produk & Jumlah', 'Harga Beli (per batch)', 'Tanggal Masuk', 'Keterangan (No. PO)'] as $f)
                                        <li>{{ $f }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="p-stock-card-footer" style="background:#F0FDF4;color:#15803D;">✓ Stok bertambah + jurnal otomatis</div>
                        </div>

                        {{-- Stok Keluar --}}
                        <div class="p-stock-card">
                            <div class="p-stock-card-header" style="background:#FFF1F2;border-bottom:1px solid #FECDD3;">
                                <span style="font-size:18px;">📤</span>
                                <div>
                                    <div style="font-size:13px;font-weight:700;color:#DC2626;">Stok Keluar</div>
                                    <div style="font-size:11px;color:#EF4444;">Bukan karena penjualan</div>
                                </div>
                            </div>
                            <div class="p-stock-card-body">
                                Barang keluar karena <strong>rusak, kadaluarsa, hilang,</strong> atau retur supplier.
                                <ul class="p-stock-list">
                                    @foreach(['Produk & Jumlah', 'Tanggal Keluar', 'Keterangan (alasan)'] as $f)
                                        <li>{{ $f }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="p-stock-card-footer" style="background:#FFF1F2;color:#DC2626;">✓ Potong batch FIFO + catat kerugian</div>
                        </div>

                        {{-- Opname --}}
                        <div class="p-stock-card">
                            <div class="p-stock-card-header" style="background:#EFF6FF;border-bottom:1px solid #BFDBFE;">
                                <span style="font-size:18px;">📋</span>
                                <div>
                                    <div style="font-size:13px;font-weight:700;color:#1D4ED8;">Penyesuaian (Opname)</div>
                                    <div style="font-size:11px;color:#2563EB;">Fisik vs sistem</div>
                                </div>
                            </div>
                            <div class="p-stock-card-body">
                                Menyesuaikan stok sistem dengan hasil hitungan fisik di gudang.
                                <ul class="p-stock-list">
                                    @foreach(['Stok Fisik (hitungan)', 'Stok Sistem (otomatis)', 'Selisih (otomatis)', 'Tanggal & Keterangan'] as $f)
                                        <li>{{ $f }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="p-stock-card-footer" style="background:#EFF6FF;color:#1D4ED8;">↑ Lebih → StokMasuk · ↓ Kurang → StokKeluar</div>
                        </div>
                    </div>

                    <div class="p-alert p-alert-warn" style="margin-top:16px;margin-bottom:0;">
                        <span class="p-alert-icon">💡</span>
                        <span>Lakukan opname saat toko <strong>tidak beroperasi</strong> atau di luar jam sibuk. Pastikan tidak ada transaksi berjalan agar data stok sistem akurat saat dicatat.</span>
                    </div>
                </div>
            </section>

            {{-- ================================================================ --}}
            {{-- 6. KEUANGAN --}}
            {{-- ================================================================ --}}
            <section id="keuangan" class="panduan-section">
                <div class="panduan-section-header">
                    <div class="panduan-section-icon" style="background:#ECFDF5;">💰</div>
                    <div>
                        <div class="panduan-section-title">6. Keuangan</div>
                        <div class="panduan-section-desc">Pemasukan, Pengeluaran, dan Kasbon Pelanggan</div>
                    </div>
                </div>
                <div class="panduan-section-body">
                    <div class="p-grid-2 p-mb-16">
                        <div class="p-card" style="border-color:#BBF7D0;">
                            <div class="p-card-title" style="color:#15803D;">📈 Pemasukan <span class="p-card-label">Keuangan → Pemasukan</span></div>
                            <p style="font-size:12px;color:var(--text-secondary);margin-bottom:8px;">Untuk pemasukan di luar penjualan. Transaksi lunas sudah otomatis tercatat.</p>
                            <div style="display:flex;flex-wrap:wrap;gap:4px;">
                                @foreach(['Saldo Awal', 'Modal Tambahan', 'Bagi Hasil', 'Pinjaman', 'Investasi', 'Lainnya'] as $t)
                                    <span class="p-badge p-badge-green">{{ $t }}</span>
                                @endforeach
                            </div>
                        </div>
                        <div class="p-card" style="border-color:#FECDD3;">
                            <div class="p-card-title" style="color:#DC2626;">📉 Pengeluaran <span class="p-card-label">Keuangan → Pengeluaran</span></div>
                            <p style="font-size:12px;color:var(--text-secondary);margin-bottom:8px;">Pengeluaran operasional (listrik, gaji, sewa) di luar pembelian stok.</p>
                            <div class="p-alert p-alert-danger" style="padding:8px 10px;margin-bottom:0;">
                                <span style="font-size:13px;">⚠</span>
                                <span style="font-size:11px;">Jangan input ulang pembelian stok — sudah otomatis tercatat dari Stok Masuk.</span>
                            </div>
                        </div>
                    </div>

                    <div style="border:1px solid #DDD6FE;border-radius:var(--radius-sm);overflow:hidden;">
                        <div style="padding:12px 16px;background:#F5F3FF;border-bottom:1px solid #DDD6FE;">
                            <div style="font-size:13px;font-weight:700;color:#6D28D9;display:flex;align-items:center;gap:6px;">⏰ Kasbon &amp; Piutang Pelanggan</div>
                        </div>
                        <div style="padding:16px;">
                            <div class="p-grid-2">
                                <div>
                                    <div style="font-size:12px;font-weight:600;margin-bottom:8px;">Cara Transaksi Kasbon</div>
                                    <ol class="p-ol">
                                        @foreach(['Di halaman Kasir, pilih produk seperti biasa', 'Pilih pelanggan (wajib diisi)', 'Pilih status: Kasbon', 'Masukkan DP jika ada', 'Proses — sisa tagihan tercatat sebagai piutang'] as $i => $s)
                                            <li><span class="p-ol-n" style="background:#F3E8FF;color:#7C3AED;">{{ $i + 1 }}</span><span>{{ $s }}</span></li>
                                        @endforeach
                                    </ol>
                                </div>
                                <div>
                                    <div style="font-size:12px;font-weight:600;margin-bottom:8px;">Cara Mencatat Pelunasan</div>
                                    <ol class="p-ol">
                                        @foreach(['Buka Keuangan → Pembayaran Kasbon atau buka Detail Transaksi', 'Cari berdasarkan nama/nomor nota', 'Klik + Catat Pembayaran / Tambah Pembayaran', 'Isi jumlah bayar, metode, tanggal', 'Status otomatis jadi Lunas jika terbayar penuh'] as $i => $s)
                                            <li><span class="p-ol-n" style="background:#F3E8FF;color:#7C3AED;">{{ $i + 1 }}</span><span>{{ $s }}</span></li>
                                        @endforeach
                                    </ol>
                                </div>
                            </div>
                            <div class="p-alert p-alert-warn" style="margin-top:12px;margin-bottom:0;">
                                <span class="p-alert-icon">💡</span>
                                <span>Pantau kolom <strong>Saldo Kasbon</strong> di Master → Pelanggan untuk monitoring piutang setiap pelanggan secara sekilas.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ================================================================ --}}
            {{-- 7. LAPORAN & DASBOR --}}
            {{-- ================================================================ --}}
            <section id="laporan" class="panduan-section">
                <div class="panduan-section-header">
                    <div class="panduan-section-icon" style="background:#F5F3FF;">📊</div>
                    <div>
                        <div class="panduan-section-title">7. Laporan &amp; Dasbor</div>
                        <div class="panduan-section-desc">Widget statistik dan cara menarik laporan periodik</div>
                    </div>
                </div>
                <div class="panduan-section-body">
                    <div class="p-h3">Widget Dasbor Utama</div>
                    <div class="panduan-feature-grid p-mb-16">
                        @php
                            $widgets = [
                                ['📅', 'Ringkasan Transaksi Harian',    'Total transaksi, pendapatan, pengeluaran, laba kotor + tren 7 hari'],
                                ['📈', 'Ringkasan Bisnis Bulanan',      'Omzet, HPP (FIFO), laba kotor, dan margin laba bulan berjalan'],
                                ['📊', 'Grafik Laba Harian',            'Grafik batang laba kotor per hari dalam bulan berjalan'],
                                ['⚖',  'Grafik Penjualan vs HPP',       'Perbandingan total penjualan dan biaya barang (HPP FIFO)'],
                                ['💸', 'Arus Kas',                      'Ringkasan pemasukan dan pengeluaran periodik'],
                                ['⚠',  'Status Persediaan',             'Produk dengan stok di bawah batas minimal — perlu diisi ulang'],
                            ];
                        @endphp
                        @foreach($widgets as [$icon, $name, $desc])
                            <div class="panduan-feature-card">
                                <span class="panduan-feature-icon">{{ $icon }}</span>
                                <div>
                                    <div class="panduan-feature-title">{{ $name }}</div>
                                    <div class="panduan-feature-desc">{{ $desc }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="p-h3">Modul Laporan (Cluster Pelaporan)</div>
                    <div class="panduan-feature-grid p-mb-16">
                        @php
                            $reports = [
                                ['📄', 'Laporan Penjualan Harian & Berkala', 'Filter transaksi, detail item terjual, dan ekspor Excel'],
                                ['💰', 'Laporan Keuntungan', 'Laba kotor bisnis (Omzet - HPP FIFO) per periode'],
                                ['📦', 'Laporan Stok Produk', 'Posisi stok, sisa batch FIFO, dan nilai persediaan saat ini'],
                                ['⚖',  'Laporan Neraca & Keuangan', 'Aset, kewajiban, modal, laba rugi bersih, dan arus kas'],
                                ['📖', 'Buku Besar & Tutup Buku', 'Catatan jurnal double-entry dan fitur penguncian periode berjalan'],
                                ['🔥', 'Produk Terlaris', 'Analisis barang dengan volume penjualan tertinggi'],
                            ];
                        @endphp
                        @foreach($reports as [$icon, $name, $desc])
                            <div class="panduan-feature-card">
                                <span class="panduan-feature-icon">{{ $icon }}</span>
                                <div>
                                    <div class="panduan-feature-title">{{ $name }}</div>
                                    <div class="panduan-feature-desc">{{ $desc }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="p-grid-2 p-mb-16">
                        <div class="p-card">
                            <div class="p-card-title">📐 Memahami Laba</div>
                            @php
                                $laba = [['Laba Kotor', '= Omzet − HPP (FIFO)'], ['Laba Bersih', '= Laba Kotor − Beban Operasional'], ['Margin (%)', '= (Laba ÷ Omzet) × 100']];
                            @endphp
                            @foreach($laba as [$label, $formula])
                                <div class="p-fact-row">
                                    <span class="p-laba-chip">{{ $label }}</span>
                                    <span>{{ $formula }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="p-card">
                            <div class="p-card-title">📥 Ekspor &amp; Tutup Buku</div>
                            <ol class="p-ol">
                                @foreach([
                                    'Buka Laporan Penjualan Harian atau Berkala di menu Pelaporan',
                                    'Gunakan filter tanggal, status, kasir, atau shift yang diinginkan',
                                    'Klik tombol Ekspor untuk mengunduh berkas Excel',
                                    'Lakukan Tutup Buku di akhir periode di menu Pelaporan → Tutup Buku untuk mengunci transaksi'
                                ] as $i => $s)
                                    <li><span class="p-ol-n">{{ $i + 1 }}</span><span>{{ $s }}</span></li>
                                @endforeach
                            </ol>
                        </div>
                    </div>

                    <div class="p-alert p-alert-warn" style="margin-bottom:0;">
                        <span class="p-alert-icon">💡</span>
                        <span>Pantau widget <strong>Status Persediaan</strong> setiap pagi sebelum toko dibuka. Widget ini menampilkan peringatan jika ada produk yang stoknya di bawah batas minimal.</span>
                    </div>
                </div>
            </section>

            {{-- ================================================================ --}}
            {{-- 8. PENGATURAN SISTEM --}}
            {{-- ================================================================ --}}
            <section id="pengaturan" class="panduan-section">
                <div class="panduan-section-header">
                    <div class="panduan-section-icon" style="background:#F3F4F6;">⚙</div>
                    <div>
                        <div class="panduan-section-title">8. Pengaturan Sistem</div>
                    </div>
                </div>
                <div class="panduan-section-body">
                    <div class="p-grid-2">
                        <div class="p-card">
                            <div class="p-card-title">🏪 Pengaturan Toko <span class="p-card-label">Pengaturan → Pengaturan Toko</span></div>
                            @foreach([['Nama Toko', 'Muncul di struk'], ['Alamat', 'Alamat toko'], ['Telepon & Email', 'Kontak toko'], ['Logo Toko', 'Foto/logo (JPG/PNG)']] as [$l, $v])
                                <div class="p-fact-row"><span class="p-fact-label">{{ $l }}</span><span>{{ $v }}</span></div>
                            @endforeach
                        </div>
                        <div class="p-card">
                            <div class="p-card-title">🖨 Pengaturan Printer <span class="p-card-label">Pengaturan → Terminal Print &amp; Print Agent</span></div>
                            <p style="font-size:11px;color:var(--text-secondary);margin-bottom:8px;line-height:1.4;">
                                Sistem Print Agent Hybrid mencetak struk secara instan dari cloud ke printer lokal kasir:
                            </p>
                            <ol class="p-ol" style="font-size:11px;line-height:1.4;">
                                <li><strong>Terminal Print:</strong> Buka Pengaturan → Terminal Print untuk mendaftarkan nama terminal, URL print agent (misal: http://localhost:6789), API Key, dan nama printer.</li>
                                <li><strong>Print Agent:</strong> Buka Pengaturan → Print Agent di browser kasir, pilih terminal terdaftar, lalu klik Simpan Konfigurasi ke Local Storage.</li>
                                <li><strong>Test:</strong> Lakukan Test Koneksi dan Test Print.</li>
                            </ol>
                        </div>
                        <div class="p-card" style="border-color:#BBF7D0;background:#F0FDF4;">
                            <div class="p-card-title" style="color:#15803D;">💼 Saldo Awal <span class="p-card-label" style="color:var(--text-muted);">Menu Utama → Setup Saldo Awal</span></div>
                            <div class="p-alert p-alert-success" style="padding:8px 10px;margin-bottom:0;">
                                <span style="font-size:13px;">✅</span>
                                <span style="font-size:11px;"><strong>Wajib diisi</strong> saat pertama kali menggunakan aplikasi. Mencatat saldo kas awal &amp; posisi persediaan agar neraca awal seimbang.</span>
                            </div>
                        </div>
                        <div class="p-card" style="border-color:#BFDBFE;background:#EFF6FF;">
                            <div class="p-card-title" style="color:#1D4ED8;">💾 Backup &amp; Restore <span class="p-card-label" style="color:var(--text-muted);">Pengaturan → Backup</span></div>
                            <p style="font-size:12px;color:#1E40AF;line-height:1.6;margin-bottom:8px;">
                                Mengamankan data dari kehilangan dengan cadangan database berkala atau manual.
                            </p>
                            @foreach([['Buat Backup', 'Klik "Buat Backup" untuk membuat cadangan database baru.'], ['Unduh ZIP', 'Unduh berkas backup (.zip) ke penyimpanan lokal Anda.'], ['Restore', 'Unggah berkas cadangan (.zip) untuk mengembalikan data jika terjadi kendala.']] as [$l, $v])
                                <div class="p-fact-row"><span style="font-weight:600;font-size:11px;min-width:75px;display:inline-block;color:#1E40AF;">{{ $l }}</span><span style="font-size:11px;color:#1E40AF;">{{ $v }}</span></div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            {{-- ================================================================ --}}
            {{-- 9. TROUBLESHOOTING --}}
            {{-- ================================================================ --}}
            <section id="troubleshooting" class="panduan-section">
                <div class="panduan-section-header">
                    <div class="panduan-section-icon" style="background:#FFF7ED;">🔧</div>
                    <div>
                        <div class="panduan-section-title">9. Troubleshooting</div>
                        <div class="panduan-section-desc">Solusi untuk masalah umum yang mungkin ditemui</div>
                    </div>
                </div>
                <div class="panduan-section-body">
                    @php
                        $troubles = [
                            [
                                'problem' => 'Produk tidak muncul di halaman Kasir',
                                'cause'   => 'Produk tidak aktif atau stok habis',
                                'steps'   => ['Buka Data Produk → Produk', 'Pastikan Status Aktif sudah dicentang', 'Periksa kolom Stok — jika 0, lakukan Stok Masuk terlebih dahulu'],
                            ],
                            [
                                'problem' => 'Kode diskon tidak berlaku / ditolak',
                                'cause'   => 'Berbagai kemungkinan: salah ketik, kadaluarsa, batas pemakaian habis, atau produk tidak diizinkan',
                                'steps'   => ['Periksa ejaan kode (huruf besar/kecil berpengaruh)', 'Pastikan kode belum melewati Tanggal Berakhir', 'Pastikan total belanja memenuhi Minimal Pembelian', 'Pastikan Maksimal Penggunaan belum tercapai', 'Pastikan produk diaktifkan opsi Izinkan Kode Diskon'],
                            ],
                            [
                                'problem' => 'Stok tidak berkurang setelah transaksi',
                                'cause'   => 'Transaksi belum benar-benar tersimpan atau dibatalkan',
                                'steps'   => ['Buka menu Pelaporan → Laporan Penjualan Harian, cari berdasarkan nomor nota atau tanggal', 'Jika tidak ditemukan, transaksi belum tersimpan — ulangi proses kasir', 'Jika ditemukan dengan status Batal, stok memang tidak berkurang'],
                            ],
                            [
                                'problem' => 'Struk tidak mencetak',
                                'cause'   => 'Masalah konfigurasi atau koneksi printer thermal lokal / agent',
                                'steps'   => ['Buka Pengaturan → Terminal Print, periksa detail terminal, URL, API Key, dan nama printer default', 'Buka Pengaturan → Print Agent, pilih terminal yang sesuai, klik Simpan Konfigurasi', 'Lakukan Test Koneksi di halaman Print Agent. Pastikan statusnya online dan service Print Agent di komputer berjalan'],
                            ],
                            [
                                'problem' => 'Error CORS Policy / Print Agent tidak merespons (Offline) saat berjalan di VPS',
                                'cause'   => 'Situs kasir menggunakan HTTP biasa (insecure) sedangkan Print Agent berjalan secara lokal (localhost/loopback). Browser memblokir koneksi ini secara otomatis demi keamanan (Private Network Access).',
                                'steps' => [
                                    'Solusi Tercepat (Bypass Browser): Pada browser komputer kasir, buka tab baru dan masuk ke alamat: chrome://flags/#block-insecure-private-network-requests (atau edge://flags/... jika menggunakan Microsoft Edge).',
                                    'Cari flag "Block insecure private network requests" (atau Respect the result of Private Network Access preflights), lalu ubah statusnya menjadi "Disabled".',
                                    'Klik tombol "Relaunch" di bagian bawah browser untuk merestart browser kasir, kemudian coba lakukan test koneksi kembali.',
                                    'Solusi Rekomendasi (Keamanan): Pasang sertifikat SSL (HTTPS) pada server VPS Anda, lalu download & install ulang Print Agent v2.1+ terbaru dari panel pengaturan (karena Print Agent terbaru sudah dilengkapi dengan handler PNA CORS).'
                                ],
                            ],
                            [
                                'problem' => 'Saldo kasbon pelanggan tidak berubah setelah pelunasan',
                                'cause'   => 'Pembayaran belum disimpan atau tersimpan dengan nilai 0',
                                'steps'   => ['Buka Keuangan → Pembayaran Kasbon atau halaman detail transaksi terkait', 'Periksa apakah pembayaran sudah tercatat dengan jumlah benar', 'Jika belum, tambahkan pembayaran baru — saldo diperbarui otomatis'],
                            ],
                            [
                                'problem' => 'Data di Laporan / Dasbor tidak sesuai',
                                'cause'   => 'Filter tanggal salah atau ada transaksi dengan status Batal',
                                'steps'   => ['Periksa filter rentang tanggal di halaman laporan', 'Klik Reset Filter untuk kembali ke tampilan default', 'Bandingkan dengan riwayat transaksi harian untuk memastikan akurasi'],
                            ],
                            [
                                'problem' => 'Tidak bisa membuat transaksi Kasbon',
                                'cause'   => 'Pelanggan belum dipilih',
                                'steps'   => ['Transaksi kasbon wajib memiliki data pelanggan', 'Pilih pelanggan terdaftar atau tambahkan pelanggan baru terlebih dahulu'],
                            ],
                            [
                                'problem' => 'Harga produk berubah tidak terduga',
                                'cause'   => 'Ada pengguna yang memperbarui harga jual produk',
                                'steps'   => ['Buka Data Produk → Log Perubahan Harga', 'Pilih produk untuk melihat siapa dan kapan harga berubah', 'Jika tidak disengaja, update kembali ke harga yang benar di menu Produk'],
                            ],
                        ];
                    @endphp

                    @foreach($troubles as $i => $t)
                        <div class="p-accordion" x-data="{ open: false }">
                            <button type="button" class="p-accordion-header" @click="open = !open">
                                <span class="p-accordion-num">{{ $i + 1 }}</span>
                                <span style="flex:1;text-align:left;">{{ $t['problem'] }}</span>
                                <span class="p-accordion-arrow" :class="open ? 'rotate-180' : ''">▼</span>
                            </button>
                            <div class="p-accordion-body" x-show="open" x-collapse>
                                <p style="margin-bottom:8px;"><strong>Penyebab:</strong> {{ $t['cause'] }}</p>
                                <div style="font-size:11px;font-weight:600;color:var(--text-primary);margin-bottom:6px;">Solusi:</div>
                                <ul class="p-accordion-solve-list">
                                    @foreach($t['steps'] as $j => $step)
                                        <li>
                                            <span class="p-solve-num">{{ $j + 1 }}</span>
                                            <span>{{ $step }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- ================================================================ --}}
            {{-- ALUR KERJA HARIAN --}}
            {{-- ================================================================ --}}
            <section id="harian" class="panduan-section">
                <div class="panduan-section-header">
                    <div class="panduan-section-icon" style="background:#ECFDF5;">📋</div>
                    <div>
                        <div class="panduan-section-title">Panduan Alur Kerja Harian</div>
                        <div class="panduan-section-desc">Checklist operasional pagi, siang, dan malam</div>
                    </div>
                </div>
                <div class="panduan-section-body">
                    <div class="p-grid-3">
                        @php
                            $daily = [
                                [
                                    'time'  => '☀ Pagi — Persiapan',
                                    'bg'    => '#FFFBEB', 'border' => '#FDE68A',
                                    'title_col' => '#D97706', 'text_col' => '#92400E',
                                    'items' => ['Periksa dasbor: ada stok yang perlu diisi ulang?', 'Pastikan shift kerja hari ini sudah aktif', 'Test cetak struk uji di halaman Print Agent untuk memastikan printer normal'],
                                ],
                                [
                                    'time'  => '⚡ Siang — Operasional',
                                    'bg'    => '#EFF6FF', 'border' => '#BFDBFE',
                                    'title_col' => '#1D4ED8', 'text_col' => '#1E40AF',
                                    'items' => ['Proses transaksi penjualan di halaman Kasir (POS)', 'Catat Stok Masuk jika ada pengiriman dari supplier', 'Catat kasbon baru atau terima pelunasan kasbon pelanggan'],
                                ],
                                [
                                    'time'  => '🌙 Malam — Penutupan',
                                    'bg'    => '#F5F3FF', 'border' => '#DDD6FE',
                                    'title_col' => '#6D28D9', 'text_col' => '#5B21B6',
                                    'items' => ['Tinjau ringkasan transaksi hari ini di Dasbor', 'Catat pengeluaran operasional di menu Keuangan → Pengeluaran', 'Lakukan tutup buku jika sudah berada di akhir periode akuntansi'],
                                ],
                            ];
                        @endphp
                        @foreach($daily as $d)
                            <div class="p-daily-card" style="background:{{ $d['bg'] }};border:1px solid {{ $d['border'] }};">
                                <div class="p-daily-title" style="color:{{ $d['title_col'] }};">{{ $d['time'] }}</div>
                                @foreach($d['items'] as $item)
                                    <div class="p-daily-item" style="color:{{ $d['text_col'] }};">{{ $item }}</div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- FOOTER --}}
            <div class="p-footer">
                Panduan Penggunaan MegaKasir &bull; Versi Mei 2026 &bull; Hubungi developer untuk bantuan teknis lebih lanjut
            </div>

        </main>
    </div>
</div>

<script>
    function setNavActive(el) {
        document.querySelectorAll('.panduan-nav-item').forEach(function(item) {
            item.classList.remove('active');
        });
        el.classList.add('active');
    }

    // Set active nav based on scroll position
    document.addEventListener('DOMContentLoaded', function () {
        var sections = document.querySelectorAll('.panduan-main section');
        var navItems = document.querySelectorAll('.panduan-nav-item');

        if (!sections.length || !navItems.length) return;

        // Set first nav item active by default
        navItems[0].classList.add('active');

        window.addEventListener('scroll', function () {
            var scrollPos = window.scrollY + 120;
            sections.forEach(function (section) {
                if (section.offsetTop <= scrollPos) {
                    var id = section.getAttribute('id');
                    navItems.forEach(function (item) {
                        item.classList.remove('active');
                        if (item.getAttribute('href') === '#' + id) {
                            item.classList.add('active');
                        }
                    });
                }
            });
        }, { passive: true });
    });
</script>
</x-filament-panels::page>
