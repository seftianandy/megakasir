<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\RequestException;

class PrintService
{
    protected string $agentUrl;
    protected string $apiKey;
    protected int $timeout;

    public function __construct()
    {
        // URL Print Agent di komputer kasir
        // Karena setiap kasir punya agent sendiri, URL ini dynamic dari session/config
        $this->agentUrl = rtrim(config('print.agent_url', 'http://localhost:6789'), '/');
        $this->apiKey   = config('print.agent_key', 'changeme-secret-key');
        $this->timeout  = config('print.timeout', 10);
    }

    /**
     * Buat instance dengan URL agent custom (per-kasir)
     */
    public static function forAgent(string $agentUrl, string $apiKey = null): static
    {
        $instance = new static();
        $instance->agentUrl = rtrim($agentUrl, '/');
        if ($apiKey) $instance->apiKey = $apiKey;
        return $instance;
    }

    /**
     * Cek apakah Print Agent aktif
     */
    public function isOnline(): bool
    {
        try {
            $response = Http::timeout(3)->get("{$this->agentUrl}/health");
            return $response->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Ambil daftar printer yang tersedia di komputer kasir
     */
    public function getPrinters(): array
    {
        try {
            $response = $this->client()->get("{$this->agentUrl}/printers");
            return $response->json('printers', []);
        } catch (\Throwable $e) {
            Log::error('PrintService: Gagal ambil daftar printer', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Print struk dari data Order
     * 
     * @param  \App\Models\Order  $order
     * @param  string|null  $printerName  Nama printer (opsional, default dari .env agent)
     */
    public function printOrder($order, ?string $printerName = null): array
    {
        $receipt = $this->buildReceiptFromOrder($order);
        return $this->printReceipt($receipt, $printerName);
    }

    /**
     * Print struk dari array receipt terstruktur
     */
    public function printReceipt(array $receipt, ?string $printerName = null): array
    {
        try {
            $payload = ['receipt' => $receipt];
            if ($printerName) $payload['printer_name'] = $printerName;

            $response = $this->client()
                ->timeout($this->timeout)
                ->post("{$this->agentUrl}/print/receipt", $payload);

            if ($response->successful()) {
                Log::info('PrintService: Struk berhasil dicetak', [
                    'order_id' => $receipt['info']['order_id'] ?? null,
                ]);
                return ['success' => true, 'message' => 'Struk berhasil dicetak'];
            }

            $error = $response->json('message', 'Terjadi kesalahan pada Print Agent');
            Log::warning('PrintService: Print gagal', ['error' => $error, 'status' => $response->status()]);
            return ['success' => false, 'message' => $error];

        } catch (RequestException $e) {
            $message = 'Print Agent tidak dapat dihubungi. Pastikan Print Agent berjalan di komputer kasir.';
            Log::error('PrintService: ' . $message, ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $message];
        } catch (\Throwable $e) {
            Log::error('PrintService: Unexpected error', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Gagal print: ' . $e->getMessage()];
        }
    }

    /**
     * Test print
     */
    public function testPrint(?string $printerName = null): array
    {
        try {
            $payload = $printerName ? ['printer_name' => $printerName] : [];
            $response = $this->client()->post("{$this->agentUrl}/print/test", $payload);
            return $response->json();
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Build receipt array dari model Order
     * Sesuaikan method ini dengan struktur model Order kamu
     */
    protected function buildReceiptFromOrder($order): array
    {
        $settings = config('print.store'); // Ambil dari config

        return [
            'paper_width' => config('print.paper_width', 48), // 48 = 80mm, 32 = 58mm

            'header' => [
                'store_name' => $settings['name'],
                'address'    => $settings['address'] ?? null,
                'phone'      => $settings['phone'] ?? null,
                'tagline'    => $settings['tagline'] ?? null,
            ],

            'info' => [
                'order_id'  => $order->order_number ?? $order->id,
                'date'      => $order->created_at->format('d/m/Y H:i'),
                'cashier'   => $order->cashier?->name ?? auth()->user()?->name,
                'customer'  => $order->customer?->name ?? 'Umum',
            ],

            // Map item dari order — sesuaikan dengan relasi model kamu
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
                'message'   => $settings['receipt_footer'] ?? 'Terima kasih sudah berbelanja!',
                'instagram' => $settings['instagram'] ?? null,
                'wifi'      => $settings['wifi'] ?? null,
            ],
        ];
    }

    protected function client()
    {
        return Http::withHeaders(['X-Api-Key' => $this->apiKey]);
    }
}
