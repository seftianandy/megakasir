/**
 * print-client.js
 *
 * SOLUSI UTAMA untuk multi-kasir:
 * Print dipanggil dari BROWSER kasir (JavaScript), bukan dari server PHP.
 * Ini penting karena "localhost:6789" harus merujuk ke komputer kasir,
 * bukan ke server Docker.
 *
 * Flow:
 *   Filament (server) → render halaman → Browser kasir
 *   Browser kasir → fetch("http://localhost:6789/print/receipt") → Print Agent
 *   Print Agent → Printer USB
 *
 * Cara pakai:
 *   1. Taruh file ini di public/js/print-client.js
 *   2. Load di layout Filament via vite atau script tag
 *   3. Panggil window.PrintClient.printReceipt(data) dari Livewire event
 */

window.PrintClient = (function () {
    // Ambil config dari meta tag yang di-render oleh Laravel
    function getConfig() {
        // Prioritas: localStorage → meta tag → default
        const storedUrl = localStorage.getItem("print_agent_url");
        const storedKey = localStorage.getItem("print_agent_key");

        // Coba baca meta tag (mungkin tidak ada di SPA)
        const metaUrl = document.querySelector(
            'meta[name="print-agent-url"]',
        )?.content;
        const metaKey = document.querySelector(
            'meta[name="print-agent-key"]',
        )?.content;

        // Jika dapat dari meta tag, langsung simpan ke localStorage
        if (metaUrl && metaUrl !== "http://localhost:6789") {
            localStorage.setItem("print_agent_url", metaUrl);
        }
        if (metaKey && metaKey.length > 0) {
            localStorage.setItem("print_agent_key", metaKey);
        }

        return {
            agentUrl: storedUrl || metaUrl || "http://localhost:6789",
            apiKey: storedKey || metaKey || "",
        };
    }

    async function request(path, method = "GET", body = null) {
        const { agentUrl, apiKey } = getConfig();
        const url = agentUrl.replace(/\/$/, "") + path;

        const options = {
            method,
            headers: {
                "Content-Type": "application/json",
                "X-Api-Key": apiKey,
            },
        };

        if (body) options.body = JSON.stringify(body);

        const response = await fetch(url, options);
        return response.json();
    }

    // ─── Public API ────────────────────────────────────────────────────────────

    async function isOnline() {
        try {
            const res = await fetch(getConfig().agentUrl + "/health", {
                method: "GET",
            });
            return res.ok;
        } catch {
            return false;
        }
    }

    async function getPrinters() {
        try {
            const data = await request("/printers");
            return data.printers || [];
        } catch {
            return [];
        }
    }

    async function printReceipt(receipt, printerName = null) {
        const payload = { receipt };
        if (printerName) payload.printer_name = printerName;

        try {
            return await request("/print/receipt", "POST", payload);
        } catch (err) {
            return {
                success: false,
                message: "Tidak dapat menghubungi Print Agent: " + err.message,
            };
        }
    }

    async function testPrint(printerName = null) {
        const payload = printerName ? { printer_name: printerName } : {};
        try {
            return await request("/print/test", "POST", payload);
        } catch (err) {
            return { success: false, message: err.message };
        }
    }

    // Simpan konfigurasi agent ke localStorage (per browser kasir)
    function saveConfig(agentUrl, apiKey) {
        localStorage.setItem("print_agent_url", agentUrl);
        localStorage.setItem("print_agent_key", apiKey);
    }

    // ─── Livewire Event Listener ───────────────────────────────────────────────
    // Gunakan flag global agar tidak ter-reset saat Livewire navigate SPA
    // me-execute ulang script ini di setiap navigasi halaman.
    function registerListeners() {
        if (!window.Livewire || window._printClientInitialized) return;

        window._printClientInitialized = true;

        let _printing = false;

        window.Livewire.on("print-receipt", async function (data) {
            if (_printing) return;
            _printing = true;

            try {
                const { receipt, printer_name } = Array.isArray(data)
                    ? data[0]
                    : data;

                const result = await printReceipt(receipt, printer_name);

                if (result.success) {
                    window.Livewire.dispatch("print-success", {
                        message: result.message,
                    });
                } else {
                    window.Livewire.dispatch("print-failed", {
                        message: result.message,
                    });
                    alert("Gagal print: " + result.message);
                }
            } finally {
                _printing = false;
            }
        });

        window.Livewire.on("print-test", async function (data) {
            const d = Array.isArray(data) ? data[0] : data;
            const result = await testPrint(d?.printer_name);

            window.Livewire.dispatch(
                result.success ? "print-success" : "print-failed",
                { message: result.message },
            );
        });

        window.Livewire.on("print-save-config", function (data) {
            const d = Array.isArray(data) ? data[0] : data;
            saveConfig(d.agent_url, d.api_key);
            window.Livewire.dispatch("print-config-saved");
        });
    }

    // First load
    if (document.readyState !== "loading") {
        registerListeners();
    } else {
        document.addEventListener("DOMContentLoaded", registerListeners);
    }

    return {
        isOnline,
        getPrinters,
        printReceipt,
        testPrint,
        saveConfig,
        getConfig,
    };
})();
