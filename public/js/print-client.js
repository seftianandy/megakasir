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
    const terminalConfigPath = "/admin/print-terminals/current";

    // Controller aktif untuk membatalkan fetch yang sedang berjalan
    // ketika Livewire SPA navigate dimulai.
    let _activeController = null;

    function newAbortController(timeoutMs = 3000) {
        // Batalkan controller sebelumnya jika masih aktif
        if (_activeController) {
            _activeController.abort();
        }
        const controller = new AbortController();
        _activeController = controller;
        const timer = setTimeout(() => controller.abort(), timeoutMs);
        controller.signal.addEventListener('abort', () => clearTimeout(timer), { once: true });
        return controller;
    }

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || "";
    }

    function getTerminalId(createIfMissing = true) {
        let terminalId = localStorage.getItem("print_terminal_id");

        if (!terminalId && createIfMissing) {
            terminalId =
                (window.crypto && crypto.randomUUID && crypto.randomUUID()) ||
                "terminal-" +
                    Math.random().toString(36).slice(2) +
                    Date.now().toString(36);
            localStorage.setItem("print_terminal_id", terminalId);
        }

        return terminalId;
    }

    function getDefaultAgentUrl() {
        const metaUrl = document.querySelector('meta[name="print-agent-url"]')?.content?.trim();
        if (metaUrl) {
            return metaUrl.replace(/\/$/, "");
        }

        return "http://localhost:6789";
    }

    function getDefaultAgentKey() {
        const metaKey = document.querySelector('meta[name="print-agent-key"]')?.content?.trim();
        return metaKey || "";
    }

    function isSecurePage() {
        return window.location.protocol === "https:";
    }

    function isLocalAgentUrl(url) {
        return /^(https?:\/\/)?(localhost|127\.0\.0\.1|::1)(:\d+)?(\/|$)/i.test(url || "");
    }

    function normalizeAgentUrlForCurrentPage(url) {
        const normalized = (url || "").trim().replace(/\/$/, "");

        if (!normalized) {
            return getDefaultAgentUrl();
        }

        if (isSecurePage() && /^http:\/\//i.test(normalized) && !isLocalAgentUrl(normalized)) {
            return "http://localhost:6789";
        }

        return normalized;
    }

    function persistTerminalConfig(data = {}) {
        if (data.terminal_id) {
            localStorage.setItem("print_terminal_id", data.terminal_id);
        }
        if (typeof data.agent_url === "string") {
            localStorage.setItem("print_agent_url", data.agent_url);
        }
        if (typeof data.agent_key === "string") {
            localStorage.setItem("print_agent_key", data.agent_key);
        }
        if (data.printer_name === null) {
            localStorage.removeItem("print_printer_name");
        } else if (typeof data.printer_name === "string") {
            localStorage.setItem("print_printer_name", data.printer_name);
        }
        if (typeof data.nama_terminal === "string") {
            localStorage.setItem("print_terminal_name", data.nama_terminal);
        }
    }

    async function fetchTerminalConfig() {
        const terminalId = getTerminalId(false);

        if (!terminalId) {
            return null;
        }

        const controller = newAbortController(3000);

        try {
            const response = await fetch(
                `${terminalConfigPath}?terminal_id=${encodeURIComponent(terminalId)}`,
                {
                    method: "GET",
                    headers: {
                        Accept: "application/json",
                    },
                    signal: controller.signal,
                },
            );

            if (!response.ok) {
                throw new Error("Gagal memuat konfigurasi terminal.");
            }

            const payload = await response.json();
            const data = payload.data || {};
            persistTerminalConfig(data);
            return data;
        } catch (err) {
            throw err;
        }
    }

    async function saveTerminalConfig({ agentUrl, apiKey, terminalId, isActive }) {
        const currentTerminalId = terminalId || getTerminalId(true);
        const payload = {
            terminal_id: currentTerminalId,
            agent_url: agentUrl,
            agent_key: apiKey,
            printer_name: localStorage.getItem("print_printer_name") || null,
            is_active: typeof isActive === "boolean" ? isActive : true,
        };

        const response = await fetch(terminalConfigPath, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": getCsrfToken(),
            },
            body: JSON.stringify(payload),
        });

        if (!response.ok) {
            throw new Error("Gagal menyimpan konfigurasi terminal.");
        }

        const result = await response.json();
        persistTerminalConfig(result.data || payload);
        return result.data || payload;
    }

    // Ambil config aktif dari localStorage browser terminal.
    // Jika belum ada terminal yang dipilih, pakai fallback berdasarkan host browser.
    function getConfig() {
        // Prioritas: localStorage → fallback berdasarkan host browser → default
        const storedUrl = localStorage.getItem("print_agent_url");
        const storedKey = localStorage.getItem("print_agent_key");
        const storedPrinter = localStorage.getItem("print_printer_name");

        return {
            agentUrl: normalizeAgentUrlForCurrentPage(storedUrl || getDefaultAgentUrl()),
            apiKey: storedKey || getDefaultAgentKey(),
            printerName: storedPrinter || "",
        };
    }

    async function request(path, method = "GET", body = null) {
        const { agentUrl, apiKey, printerName } = getConfig();
        const url = agentUrl.replace(/\/$/, "") + path;

        const options = {
            method,
            headers: {
                "Content-Type": "application/json",
                "X-Api-Key": apiKey,
            },
        };

        const payload = body ? { ...body } : {};
        if (payload && !payload.printer_name && printerName) {
            payload.printer_name = printerName;
        }

        if (Object.keys(payload).length > 0) {
            options.body = JSON.stringify(payload);
        }

        const response = await fetch(url, options);
        return response.json();
    }

    // ─── Public API ────────────────────────────────────────────────────────────

    async function isOnline() {
        try {
            const controller = newAbortController(3000);
            const res = await fetch(getConfig().agentUrl + "/health", {
                method: "GET",
                signal: controller.signal,
            });
            return res.ok;
        } catch {
            return false;
        }
    }

    async function canAuthenticate() {
        try {
            const data = await request("/printers");
            return Array.isArray(data.printers);
        } catch {
            return false;
        }
    }

    // Cek autentikasi langsung dengan credential yang diberikan (tidak pakai localStorage)
    async function canAuthenticateWith(agentUrl, apiKey) {
        try {
            const controller = newAbortController(3000);
            const url = agentUrl.replace(/\/$/, "") + "/printers";
            const res = await fetch(url, {
                method: "GET",
                headers: {
                    "Content-Type": "application/json",
                    "X-Api-Key": apiKey || "",
                },
                signal: controller.signal,
            });
            const data = await res.json();
            return Array.isArray(data.printers);
        } catch {
            return false;
        }
    }

    // Cek online langsung dengan URL yang diberikan (tidak pakai localStorage)
    async function isOnlineAt(agentUrl) {
        try {
            const controller = newAbortController(3000);
            const res = await fetch(agentUrl.replace(/\/$/, "") + "/health", {
                method: "GET",
                signal: controller.signal,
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

    async function testPrint(printerName = null, receiptExtras = {}) {
        const payload = {
            ...(printerName ? { printer_name: printerName } : {}),
            ...(receiptExtras && typeof receiptExtras === "object" ? receiptExtras : {}),
        };
        try {
            return await request("/print/test", "POST", payload);
        } catch (err) {
            return { success: false, message: err.message };
        }
    }

    // Simpan konfigurasi agent ke localStorage (per browser kasir)
    function saveConfig(agentUrl, apiKey, terminalId = "", printerName = null) {
        const config = {
            agent_url: agentUrl,
            agent_key: apiKey,
            terminal_id: terminalId,
        };

        config.printer_name = printerName;

        persistTerminalConfig(config);
        return saveTerminalConfig({
            agentUrl,
            apiKey,
            terminalId,
        });
    }

    async function syncTerminalConfig() {
        try {
            return await fetchTerminalConfig();
        } catch (error) {
            return null;
        }
    }

    async function refreshTerminalConfigBeforePrint() {
        const terminalId = localStorage.getItem("print_terminal_id");

        if (!terminalId) {
            return null;
        }

        return await syncTerminalConfig();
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
                await refreshTerminalConfigBeforePrint();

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

            await refreshTerminalConfigBeforePrint();

            const result = await testPrint(d?.printer_name, {
                logo_png_base64: d?.logo_png_base64 || null,
            });

            window.Livewire.dispatch(
                result.success ? "print-success" : "print-failed",
                { message: result.message },
            );
        });

        window.Livewire.on("print-save-config", async function (data) {
            const d = Array.isArray(data) ? data[0] : data;

            try {
                await saveConfig(d.agent_url, d.api_key, d.terminal_id || "", d.printer_name || null);
                window.Livewire.dispatch("print-config-saved");
            } catch (error) {
                window.Livewire.dispatch("print-failed", {
                    message:
                        error?.message ||
                        "Gagal menyimpan konfigurasi terminal.",
                });
            }
        });

        // Event baru: hanya update localStorage, tanpa server POST
        // Digunakan oleh saveConfig() dan testPrint() di PHP agar tidak
        // menyebabkan session expiry akibat CSRF token rotation dari raw fetch.
        window.Livewire.on("print-persist-local", function (data) {
            const d = Array.isArray(data) ? data[0] : data;
            persistTerminalConfig({
                terminal_id:  d.terminal_id || "",
                agent_url:    d.agent_url   || "",
                agent_key:    d.api_key     || "",
                printer_name: d.printer_name ?? null,
            });
        });
    }

    // First load
    if (document.readyState !== "loading") {
        registerListeners();
    } else {
        document.addEventListener("DOMContentLoaded", registerListeners);
    }

    // Batalkan semua fetch ke Print Agent yang masih pending
    // ketika Livewire SPA mulai navigasi ke halaman lain.
    // Ini mencegah ERR_FAILED karena request lama interferensi dengan prefetch Livewire.
    document.addEventListener("livewire:navigate", function () {
        if (_activeController) {
            _activeController.abort();
            _activeController = null;
        }
    });

    return {
        getTerminalId,
        fetchTerminalConfig,
        saveTerminalConfig,
        syncTerminalConfig,
        persistTerminalConfigLocal: persistTerminalConfig,
        isOnline,
        isOnlineAt,
        getPrinters,
        canAuthenticate,
        canAuthenticateWith,
        printReceipt,
        testPrint,
        saveConfig,
        getConfig,
    };
})();
