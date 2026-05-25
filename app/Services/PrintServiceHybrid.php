<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Livewire\Component;

/**
 * PrintServiceHybrid
 * 
 * Karena server Docker tidak bisa akses localhost di komputer kasir,
 * kita gunakan pendekatan hybrid:
 *   1. PHP/Filament menyiapkan data receipt
 *   2. PHP men-dispatch Livewire event
 *   3. JavaScript (print-client.js) di browser kasir menangkap event
 *   4. JS memanggil Print Agent di localhost kasir
 *   5. Print Agent mencetak ke printer USB
 * 
 * Gunakan class ini sebagai pengganti PrintService jika kasir
 * mengakses aplikasi dari komputer yang berbeda dengan server Docker.
 */
class PrintServiceHybrid
{
    /**
     * Trigger print dari Filament Action / Livewire Component.
     * 
     * Cara pakai di Action:
     *   ->action(function ($record, Component $livewire) {
     *       (new PrintServiceHybrid)->dispatchPrint($livewire, $record);
     *   })
     */
    public function dispatchPrint($livewire, $order, ?string $printerName = null): void
    {
        $receipt = $this->buildReceiptFromOrder($order);

        // Dispatch ke browser via Livewire — print-client.js yang akan handle
        $livewire->dispatch('print-receipt', [
            'receipt'      => $receipt,
            'printer_name' => $printerName,
        ]);

        Log::info('PrintServiceHybrid: Dispatched print event', [
            'order_id' => $order->id ?? null,
        ]);
    }

    /**
     * Trigger test print
     */
    public function dispatchTestPrint($livewire, ?string $printerName = null): void
    {
        $livewire->dispatch('print-test', [
            'printer_name' => $printerName,
        ]);
    }

    /**
     * Kirim config agent ke browser (disimpan di localStorage kasir)
     */
    public function dispatchSaveConfig($livewire, string $terminalId, string $agentUrl, string $apiKey, ?string $printerName = null): void
    {
        $livewire->dispatch('print-save-config', [
            'terminal_id' => $terminalId,
            'agent_url' => $agentUrl,
            'api_key'   => $apiKey,
            'printer_name' => $printerName,
        ]);
    }

    /**
     * Build receipt array dari model Order.
     * ⚠️  Sesuaikan dengan struktur model Order kamu!
     */
    protected function buildReceiptFromOrder($order): array
    {
        $settings = config('print.store');

        return [
            'paper_width' => config('print.paper_width', 48),

            'header' => [
                'store_name' => $settings['name'],
                'address'    => $settings['address'] ?? null,
                'phone'      => $settings['phone'] ?? null,
                'tagline'    => $settings['tagline'] ?? null,
            ],

            'info' => [
                'order_id'  => $order->order_number ?? '#' . $order->id,
                'date'      => $order->created_at->format('d/m/Y H:i'),
                'cashier'   => $order->cashier?->name ?? auth()->user()?->name,
                'customer'  => $order->customer?->name ?? 'Umum',
            ],

            'items' => $order->items->map(fn($item) => [
                'name'     => $item->product->name,
                'qty'      => $item->quantity,
                'price'    => $item->unit_price,
                'subtotal' => $item->subtotal,
                'discount' => $item->discount ?? 0,
            ])->toArray(),

            'totals' => [
                'subtotal'       => $order->subtotal,
                'discount'       => $order->discount ?? 0,
                'tax'            => $order->tax ?? 0,
                'tax_rate'       => $order->tax_rate ?? 11,
                'service_charge' => $order->service_charge ?? 0,
                'grand_total'    => $order->grand_total,
                'paid'           => $order->paid_amount,
                'change'         => $order->change_amount,
                'payment_method' => $order->payment_method ?? 'Cash',
            ],

            'footer' => [
                'message'   => $settings['receipt_footer'] ?? 'Terima kasih!',
                'instagram' => $settings['instagram'] ?? null,
                'wifi'      => $settings['wifi'] ?? null,
            ],
        ];
    }
}
