<?php

namespace App\Traits;

use App\Models\PengaturanPrinter;
use App\Models\PengaturanToko;
use App\Models\PrintTerminal;
use App\Models\Transaksi;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Trait HasPrintStruk
 *
 * Gunakan trait ini di semua Filament Page / Livewire Component
 * yang membutuhkan fitur cetak struk.
 *
 * Cara pakai:
 *   use App\Traits\HasPrintStruk;
 *
 *   class Kasir extends Page {
 *       use HasPrintStruk;
 *   }
 *
 * Lalu panggil:
 *   $this->printStruk($transaksi);
 */
trait HasPrintStruk
{
    /**
     * Entry point utama — otomatis pilih metode cetak
     * berdasarkan pengaturan tipe_koneksi di database.
     */
    public function printStruk(Transaksi $transaksi): void
    {
        if ($this->hasActivePrintTerminal()) {
            $this->printViaAgent($transaksi);

            return;
        }

        $pengaturan = PengaturanPrinter::first();
        $tipe = $pengaturan?->tipe_koneksi ?? 'local';

        match ($tipe) {
            'thermal_agent' => $this->printViaAgent($transaksi),
            'bluetooth'     => $this->printViaBluetooth($transaksi),
            default         => $this->printViaLocal($transaksi),
        };
    }

    /**
     * Mode thermal_agent sekarang mengikuti terminal aktif di browser session.
     * Jika browser sudah memilih terminal dengan Print Agent, mode ini
     * diprioritaskan tanpa bergantung pada PengaturanPrinter global.
     */
    protected function hasActivePrintTerminal(): bool
    {
        $terminalId = session('print_terminal_id');

        if (blank($terminalId)) {
            return false;
        }

        $terminal = PrintTerminal::where('terminal_id', $terminalId)->first();

        return filled($terminal?->agent_url) && filled($terminal?->agent_key);
    }

    // ─── Thermal Agent ────────────────────────────────────────────────────────

    /**
     * Cetak via Print Agent (JS fetch ke localhost:6789)
     */
    protected function printViaAgent(Transaksi $transaksi): void
    {
        $transaksi->load([
            'detailTransaksi',
            'metodePembayaran',
            'pelanggan',
            'kodeDiskon',
            'pajakPpn',
        ]);

        $toko = PengaturanToko::first();

        $receipt = [
            'paper_width' => 32, // 32 = 58mm | 48 = 80mm
            'logo_png_base64' => $this->buildLogoPngBase64($toko),

            'header' => [
                'store_name' => $toko?->nama_toko ?? config('app.name'),
                'address'    => $toko?->alamat,
                'phone'      => $toko?->telepon,
                'tagline'    => $toko?->keterangan,
            ],

            'info' => [
                'order_id' => $transaksi->nota_transaksi,
                'date'     => $transaksi->tanggal_transaksi->format('d/m/Y H:i'),
                'cashier'  => $transaksi->user?->name ?? auth()->user()?->name,
                'customer' => $transaksi->pelanggan?->nama ?? 'Umum',
                'status'   => $transaksi->status_pembayaran,
            ],

            'items' => $transaksi->detailTransaksi->map(fn ($item) => [
                'name'     => $item->nama_produk,
                'qty'      => $item->jumlah,
                'unit'     => $item->nama_satuan,
                'price'    => $item->harga_satuan,
                'subtotal' => $item->subtotal,
                'discount' => $item->total_diskon ?? 0,
            ])->toArray(),

            'totals' => [
                'subtotal'                => $transaksi->subtotal,
                'discount_product'        => $transaksi->total_diskon_produk ?? 0,
                'discount_code'           => $transaksi->total_diskon_kode ?? 0,
                'discount_code_label'     => $transaksi->kodeDiskon?->kode,
                'discount'                => $transaksi->total_diskon ?? 0,
                'subtotal_after_discount' => $transaksi->total_akhir
                    ?? ($transaksi->subtotal - ($transaksi->total_diskon ?? 0)),
                'tax'                     => $transaksi->nilai_pajak ?? 0,
                'tax_rate'                => $transaksi->pajakPpn?->persen ?? 11,
                'grand_total'             => $transaksi->grand_total,
                'paid'                    => $transaksi->total_bayar,
                'change'                  => $transaksi->kembalian ?? 0,
                'remaining'               => $transaksi->sisa_pembayaran ?? 0,
                'payment_method'          => $transaksi->metodePembayaran?->nama_metode ?? '-',
                'payment_status'          => $transaksi->status_pembayaran,
            ],

            'footer' => [
                'instagram' => null,
                'wifi'      => null,
            ],
        ];

        // Ambil printer_name dari database (PrintTerminal) berdasarkan session terminal aktif.
        // Ini memastikan printer_name selalu up-to-date dari DB, bukan dari localStorage
        // browser yang bisa saja stale (nilai lama) jika pernah diubah tanpa refresh halaman.
        $printerName = $this->getTerminalPrinterName();

        $this->dispatch('print-receipt', receipt: $receipt, printer_name: $printerName);
    }

    /**
     * Ambil printer_name dari PrintTerminal aktif di session.
     * Mengembalikan null jika belum ada terminal aktif atau printer belum dikonfigurasi.
     */
    protected function getTerminalPrinterName(): ?string
    {
        $terminalId = session('print_terminal_id');

        if (blank($terminalId)) {
            return null;
        }

        $terminal = PrintTerminal::where('terminal_id', $terminalId)->first();

        return filled($terminal?->printer_name) ? $terminal->printer_name : null;
    }

    /**
     * Cetak via Bluetooth (dispatch event ke browser)
     */
    protected function printViaBluetooth(Transaksi $transaksi): void
    {
        $this->dispatch('cetak-struk-bluetooth', transaksiId: $transaksi->id);
    }

    /**
     * Cetak via Local (redirect ke halaman cetak lama)
     */
    protected function printViaLocal(Transaksi $transaksi): mixed
    {
        return redirect()->route('transaksi.cetak-struk', $transaksi->id);
    }

    // ─── Livewire Event Handlers ──────────────────────────────────────────────

    public function onPrintSuccess(string $message = ''): void
    {
        Notification::make()
            ->title('Struk Dicetak')
            ->body($message ?: 'Struk berhasil dicetak.')
            ->success()
            ->send();
    }

    public function onPrintFailed(string $message = ''): void
    {
        Notification::make()
            ->title('Gagal Print')
            ->body($message ?: 'Print Agent tidak merespons.')
            ->danger()
            ->persistent()
            ->send();
    }

    protected function buildLogoPngBase64(?PengaturanToko $toko): ?string
    {
        if (! $toko || blank($toko->logo)) {
            return null;
        }

        try {
            $logoPath = Storage::disk('public')->path($toko->logo);

            if (! file_exists($logoPath)) {
                return null;
            }

            return base64_encode(file_get_contents($logoPath));
        } catch (\Throwable) {
            return null;
        }
    }
}
