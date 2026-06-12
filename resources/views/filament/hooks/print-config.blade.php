{{--
    resources/views/filament/hooks/print-config.blade.php
    
    Di-render di <head> setiap halaman Filament.
    Menyediakan konfigurasi default Print Agent untuk print-client.js.
    
    Catatan keamanan:
    - Meta tag ini visible di page source
    - API Key default dari config — kasir bisa override via Pengaturan Printer (localStorage)
    - Jika ingin lebih ketat, kosongkan content API key di sini dan 
      wajibkan kasir set manual via halaman settings
--}}
<meta name="print-agent-url" content="{{ config('print.agent_browser_url', 'http://localhost:6789') }}">
<meta name="print-agent-key" content="{{ config('print.agent_key', '') }}">
