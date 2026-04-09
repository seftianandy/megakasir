<footer class="bg-gray-200 text-center py-4 text-sm text-gray-600">
    <strong>Copyright &copy; {{ now()->year }} Megakasir</strong> - CV IT TECH PRODUCTION. All Rights Reserved.
    <span class="text-right"><strong>Version App</strong> 2.5.0 in use.</span>
</footer>

<meta name="print-agent-url" content="{{ config('print.agent_browser_url', 'http://localhost:6789') }}">
<meta name="print-agent-key" content="{{ config('print.agent_key', '') }}">
<script src="{{ asset('js/print-client.js') }}"></script>
<script>
    // Simpan config ke localStorage saat load,
    // agar tetap tersedia meskipun meta tag hilang saat SPA navigation
    (function() {
        const url = document.querySelector('meta[name="print-agent-url"]')?.content;
        const key = document.querySelector('meta[name="print-agent-key"]')?.content;
        if (url) localStorage.setItem('print_agent_url', url);
        if (key) localStorage.setItem('print_agent_key', key);
    })();
</script>