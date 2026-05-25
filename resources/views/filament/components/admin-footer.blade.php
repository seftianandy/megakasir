<footer class="bg-gray-200 text-center py-4 text-sm text-gray-600">
    <strong>Copyright &copy; {{ now()->year }} Megakasir</strong> - CV IT TECH PRODUCTION. All Rights Reserved.
    <span class="text-right"><strong>Version App</strong> 2.5.5 in use.</span>
</footer>

<meta name="print-agent-url" content="{{ config('print.agent_browser_url', 'http://localhost:6789') }}">
<meta name="print-agent-key" content="{{ config('print.agent_key', '') }}">
<script src="{{ asset('js/print-client.js') }}"></script>
<script>
    // Konfigurasi terminal dikelola oleh print-client.js dan endpoint print-terminals.
</script>
