<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Models\PengaturanToko;
use App\Models\PengaturanPrinter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\EscposImage;

class TransaksiController extends Controller
{
    public function cetakStruk($id)
    {
        $pengaturanPrinter = PengaturanPrinter::first();

        $transaksi = Transaksi::with([
            'user',
            'detailTransaksi.produk',
            'metodePembayaran',
            'pelanggan',
            'kodeDiskon',
            'pajakPpn'
        ])->findOrFail($id);

        $toko = PengaturanToko::first();

        try {
            // 🔹 DETEKSI SISTEM OPERASI
            $os = PHP_OS_FAMILY;

            if ($os === 'Darwin') { // macOS
                $printerName = $pengaturanPrinter->macos_print_connector;
                $tmpFile = tempnam(sys_get_temp_dir(), 'receipt_');

                if (! $tmpFile) {
                    throw new \Exception('Gagal membuat file sementara untuk print.');
                }

                $connector = new FilePrintConnector($tmpFile);
                $printer = new Printer($connector);
                $this->writeEscPosReceipt($printer, $transaksi, $toko);

                $command = $printerName
                    ? 'lp -d ' . escapeshellarg($printerName) . ' -o raw ' . escapeshellarg($tmpFile)
                    : 'lp -o raw ' . escapeshellarg($tmpFile);

                exec($command);
                @unlink($tmpFile);

                return back()->with('success', 'Struk berhasil dicetak!');
            } elseif ($os === 'Windows') {
                $connector = new WindowsPrintConnector($pengaturanPrinter->windows_print_connector);
            } elseif ($os === 'Linux') {
                $connector = new FilePrintConnector($pengaturanPrinter->linux_print_connector);
            } else {
                throw new \Exception("Sistem operasi tidak didukung.");
            }

            // 🔹 INISIALISASI PRINTER (untuk Windows & Linux)
            $printer = new Printer($connector);
            $this->writeEscPosReceipt($printer, $transaksi, $toko);

            return back()->with('success', 'Struk berhasil dicetak!');

        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mencetak struk: ' . $e->getMessage());
        }
    }

    protected function writeEscPosReceipt(Printer $printer, Transaksi $transaksi, ?PengaturanToko $toko): void
    {
        // Cetak logo jika tersedia
        $this->printStoreLogo($printer, $toko);

        // Header toko
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->setEmphasis(true);
        $printer->text(strtoupper($toko?->nama_toko ?? config('app.name')) . "\n");
        $printer->setEmphasis(false);
        if ($toko?->alamat) {
            $printer->text($toko->alamat . "\n");
        }
        if ($toko?->telepon) {
            $printer->text("Telp: " . $toko->telepon . "\n");
        }
        $printer->text(date('d/m/Y H:i', strtotime($transaksi->tanggal_transaksi)) . "\n");
        $printer->text(str_repeat("=", 32) . "\n");
        $printer->feed();

        // Info transaksi
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text("Kode: " . $transaksi->nota_transaksi . "\n");
        $printer->text("Kasir: " . $transaksi->user->name . "\n");

        if ($transaksi->pelanggan) {
            $printer->text("Pelanggan: " . $transaksi->pelanggan->nama_pelanggan . "\n");
        }

        $printer->text("Status: " . strtoupper($transaksi->status_pembayaran) . "\n");
        $printer->text(str_repeat("-", 32) . "\n");

        // Detail barang
        foreach ($transaksi->detailTransaksi as $item) {
            $printer->text($item->nama_produk . "\n");

            $line = sprintf(
                "%-3s x %-8s Rp%-10s\n",
                $item->jumlah . ' ' . $item->nama_satuan,
                number_format($item->harga_satuan, 0, ',', '.'),
                number_format($item->subtotal, 0, ',', '.')
            );
            $printer->text($line);

            if ($item->total_diskon > 0) {
                $printer->text(sprintf(
                    "  Diskon Item: -Rp%s\n",
                    number_format($item->total_diskon, 0, ',', '.')
                ));
            }
        }

        // Ringkasan pembayaran
        $printer->text(str_repeat("=", 32) . "\n");
        $printer->text(sprintf(
            "Subtotal  : Rp%s\n",
            number_format($transaksi->subtotal, 0, ',', '.')
        ));

        if ($transaksi->total_diskon_produk > 0) {
            $printer->text(sprintf(
                "Diskon Produk: -Rp%s\n",
                number_format($transaksi->total_diskon_produk, 0, ',', '.')
            ));
        }

        if ($transaksi->total_diskon_kode > 0) {
            $kodeDiskonText = "Diskon Kode";
            if ($transaksi->kodeDiskon) {
                $kodeDiskonText .= " (" . $transaksi->kodeDiskon->kode . ")";
            }
            $printer->text(sprintf(
                "%s: -Rp%s\n",
                $kodeDiskonText,
                number_format($transaksi->total_diskon_kode, 0, ',', '.')
            ));
        }

        if ($transaksi->total_diskon > 0) {
            $printer->text(sprintf(
                "Total Diskon: -Rp%s\n",
                number_format($transaksi->total_diskon, 0, ',', '.')
            ));
        }

        if ($transaksi->nilai_pajak > 0) {
            $printer->text(str_repeat("-", 32) . "\n");
            $printer->text(sprintf(
                "Total Akhir: Rp%s\n",
                number_format($transaksi->total_akhir ?? ($transaksi->subtotal - $transaksi->total_diskon), 0, ',', '.')
            ));

            $persen = $transaksi->pajakPpn ? $transaksi->pajakPpn->persen : 11;
            $printer->text(sprintf(
                "PPN %s%%   : +Rp%s\n",
                $persen,
                number_format($transaksi->nilai_pajak, 0, ',', '.')
            ));
        }

        $printer->setEmphasis(true);
        $printer->text(sprintf(
            "GRAND TOTAL: Rp%s\n",
            number_format($transaksi->grand_total, 0, ',', '.')
        ));
        $printer->setEmphasis(false);

        $printer->text(str_repeat("-", 32) . "\n");
        $printer->text(sprintf(
            "Uang Bayar : Rp%s\n",
            number_format($transaksi->total_bayar, 0, ',', '.')
        ));

        if ($transaksi->status_pembayaran === 'lunas') {
            $printer->text(sprintf(
                "Kembalian  : Rp%s\n",
                number_format($transaksi->kembalian, 0, ',', '.')
            ));
        } else {
            $printer->text(sprintf(
                "Sisa Bayar : Rp%s\n",
                number_format($transaksi->sisa_pembayaran, 0, ',', '.')
            ));
        }

        $printer->text("Metode     : " . ($transaksi->metodePembayaran->nama_metode ?? '-') . "\n");

        $printer->feed();
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->text(str_repeat("=", 32) . "\n");
        $printer->text("~ Terima Kasih ~\n");
        $printer->text("Barang yang sudah dibeli\n");
        $printer->text("tidak dapat dikembalikan.\n");

        $printer->feed(3);
        $printer->cut();
        $printer->close();
    }

    protected function printStoreLogo(Printer $printer, ?PengaturanToko $toko): void
    {
        if (! $toko || blank($toko->logo)) {
            return;
        }

        try {
            $logoPath = $toko->resolvePrintReadyLogoPath();

            if (! $logoPath) {
                return;
            }

            $logo = EscposImage::load($logoPath, false);
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->graphics($logo);
            $printer->feed(1);
        } catch (\Throwable $e) {
            return;
        }
    }

    /**
     * Generate teks struk untuk macOS
     */
    private function generateStrukText($transaksi, $toko)
    {
        $struk = str_repeat("=", 32) . "\n";
        $struk .= strtoupper($toko->nama_toko) . "\n";
        $struk .= $toko->alamat . "\n";
        $struk .= "Telp: " . $toko->telepon . "\n";
        $struk .= date('d/m/Y H:i', strtotime($transaksi->tanggal_transaksi)) . "\n";
        $struk .= str_repeat("=", 32) . "\n";

        $struk .= "Kode: " . $transaksi->nota_transaksi . "\n";
        $struk .= "Kasir: " . $transaksi->user->name . "\n";

        if ($transaksi->pelanggan) {
            $struk .= "Pelanggan: " . $transaksi->pelanggan->nama_pelanggan . "\n";
        }

        $struk .= "Status: " . strtoupper($transaksi->status_pembayaran) . "\n";
        $struk .= str_repeat("-", 32) . "\n";

        // Detail Barang
        foreach ($transaksi->detailTransaksi as $item) {
            $struk .= $item->nama_produk . "\n";
            $struk .= sprintf("%-3s x %-8s %13s\n",
                $item->jumlah . ' ' . $item->nama_satuan,
                number_format($item->harga_satuan, 0, ',', '.'),
                number_format($item->subtotal, 0, ',', '.')
            );

            if ($item->total_diskon > 0) {
                $struk .= sprintf("  Diskon Item: -%s\n",
                    number_format($item->total_diskon, 0, ',', '.')
                );
            }
        }

        // Ringkasan
        $struk .= str_repeat("=", 32) . "\n";
        $struk .= sprintf("Subtotal  : Rp%s\n", number_format($transaksi->subtotal, 0, ',', '.'));

        if ($transaksi->total_diskon_produk > 0) {
            $struk .= sprintf("Diskon Produk: -Rp%s\n", number_format($transaksi->total_diskon_produk, 0, ',', '.'));
        }

        if ($transaksi->total_diskon_kode > 0) {
            $kodeText = "Diskon Kode";
            if ($transaksi->kodeDiskon) {
                $kodeText .= " (" . $transaksi->kodeDiskon->kode . ")";
            }
            $struk .= sprintf("%s: -Rp%s\n", $kodeText, number_format($transaksi->total_diskon_kode, 0, ',', '.'));
        }

        if ($transaksi->total_diskon > 0) {
            $struk .= sprintf("Total Diskon: -Rp%s\n", number_format($transaksi->total_diskon, 0, ',', '.'));
        }

        $struk .= str_repeat("-", 32) . "\n";
        $struk .= sprintf("Total Akhir: Rp%s\n",
            number_format($transaksi->total_akhir ?? ($transaksi->subtotal - $transaksi->total_diskon), 0, ',', '.')
        );

        if ($transaksi->nilai_pajak > 0) {
            $persen = $transaksi->pajakPpn ? $transaksi->pajakPpn->persen : 11;
            $struk .= sprintf("PPN %s%%   : +Rp%s\n", $persen, number_format($transaksi->nilai_pajak, 0, ',', '.'));
        }

        $struk .= sprintf("GRAND TOTAL: Rp%s\n", number_format($transaksi->grand_total, 0, ',', '.'));
        $struk .= str_repeat("-", 32) . "\n";

        $struk .= sprintf("Uang Bayar : Rp%s\n", number_format($transaksi->total_bayar, 0, ',', '.'));

        if ($transaksi->status_pembayaran === 'lunas') {
            $struk .= sprintf("Kembalian  : Rp%s\n", number_format($transaksi->kembalian, 0, ',', '.'));
        } else {
            $struk .= sprintf("Kurang Bayar : Rp%s\n", number_format($transaksi->sisa_pembayaran, 0, ',', '.'));
        }

        $struk .= "Metode     : " . ($transaksi->metodePembayaran->nama_metode ?? '-') . "\n";
        $struk .= str_repeat("=", 32) . "\n";
        $struk .= "~ Terima Kasih ~\n";
        $struk .= "Barang yang sudah dibeli\n";
        $struk .= "tidak dapat dikembalikan.\n\n\n\n\n";

        return $struk;
    }

    /**
     * Cetak Invoice dalam format PDF
     */
    public function cetakInvoice($id)
    {
        $transaksi = Transaksi::with([
            'user',
            'pelanggan',
            'detailTransaksi.produk',
            'detailTransaksi.satuan',
            'metodePembayaran',
            'kodeDiskon',
            'pajakPpn',
            'shiftKerja'
        ])->findOrFail($id);

        $toko = PengaturanToko::first();

        $pdf = Pdf::loadView('exports.invoice-transaksi', [
            'transaksi' => $transaksi,
            'toko' => $toko,
        ])->setPaper('a4', 'portrait');

        $filename = 'invoice-' . preg_replace('/[^A-Za-z0-9_-]/', '', $transaksi->nota_transaksi) . '.pdf';

        return $pdf->download($filename);

    }

    /**
     * Get data struk dalam format JSON (untuk Bluetooth printing via browser)
     */
    public function getStrukData($id)
    {
        $transaksi = Transaksi::with([
            'user',
            'detailTransaksi.produk',
            'metodePembayaran',
            'pelanggan',
            'kodeDiskon',
            'pajakPpn'
        ])->findOrFail($id);

        $toko = PengaturanToko::first();

        $items = [];
        foreach ($transaksi->detailTransaksi as $item) {
            $items[] = [
                'nama_produk' => $item->nama_produk,
                'jumlah' => $item->jumlah,
                'nama_satuan' => $item->nama_satuan,
                'harga_satuan' => $item->harga_satuan,
                'subtotal' => $item->subtotal,
                'total_diskon' => $item->total_diskon ?? 0,
            ];
        }

        return response()->json([
            'toko' => [
                'nama_toko' => $toko->nama_toko ?? '',
                'alamat' => $toko->alamat ?? '',
                'telepon' => $toko->telepon ?? '',
            ],
            'transaksi' => [
                'nota_transaksi' => $transaksi->nota_transaksi,
                'tanggal_transaksi' => date('d/m/Y H:i', strtotime($transaksi->tanggal_transaksi)),
                'kasir' => $transaksi->user->name ?? '-',
                'pelanggan' => $transaksi->pelanggan->nama_pelanggan ?? null,
                'status_pembayaran' => strtoupper($transaksi->status_pembayaran),
            ],
            'items' => $items,
            'ringkasan' => [
                'subtotal' => $transaksi->subtotal,
                'total_diskon_produk' => $transaksi->total_diskon_produk ?? 0,
                'total_diskon_kode' => $transaksi->total_diskon_kode ?? 0,
                'kode_diskon' => $transaksi->kodeDiskon->kode ?? null,
                'total_diskon' => $transaksi->total_diskon ?? 0,
                'total_akhir' => $transaksi->total_akhir ?? ($transaksi->subtotal - ($transaksi->total_diskon ?? 0)),
                'nilai_pajak' => $transaksi->nilai_pajak ?? 0,
                'persen_pajak' => $transaksi->pajakPpn ? $transaksi->pajakPpn->persen : 0,
                'grand_total' => $transaksi->grand_total,
                'total_bayar' => $transaksi->total_bayar,
                'kembalian' => $transaksi->kembalian ?? 0,
                'sisa_pembayaran' => $transaksi->sisa_pembayaran ?? 0,
                'status_pembayaran' => $transaksi->status_pembayaran,
                'metode_pembayaran' => $transaksi->metodePembayaran->nama_metode ?? '-',
            ],
        ]);
    }
}
