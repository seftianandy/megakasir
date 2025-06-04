<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Models\PengaturanToko;
use App\Models\PengaturanPrinter;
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

        $transaksi = Transaksi::with(['user', 'detailTransaksi.produk', 'metodePembayaran'])->findOrFail($id);
        $toko = PengaturanToko::first();

        try {
            // 🔹 DETEKSI SISTEM OPERASI
            $os = PHP_OS_FAMILY;
            if ($os === 'Windows') {
                $connector = new WindowsPrintConnector($pengaturanPrinter->windows_print_connector); // Ganti nama printer sesuai sistem Windows
            } elseif ($os === 'Linux') {
                $connector = new FilePrintConnector($pengaturanPrinter->linux_print_connector); // Ganti sesuai lokasi printer di Linux
            } elseif ($os === 'Darwin') { // macOS
                if ($os === 'Darwin') { // macOS
                    $printerName = $pengaturanPrinter->macos_print_connector; // Ganti dengan nama printer dari `lpstat -p -d`

                    // Format struk lengkap
                    $struk = "===========================\n";
                    $struk .= strtoupper($toko->nama_toko) . "\n";
                    $struk .= $toko->alamat . "\n";
                    $struk .= "Telp: " . $toko->telepon . "\n";
                    $struk .= date('d/m/Y H:i') . "\n";
                    $struk .= "===========================\n";
                    $struk .= "Kode: " . $transaksi->nota_transaksi . "\n";
                    $struk .= "Kasir: " . $transaksi->user->name . "\n";
                    $struk .= str_repeat("-", 32) . "\n";

                    foreach ($transaksi->detailTransaksi as $item) {
                        $struk .= $item->produk->nama_produk . "\n";
                        $struk .= sprintf("%-3s x %-8s %13s\n",
                            $item->jumlah,
                            number_format($item->harga_satuan, 0, ',', '.'),
                            number_format($item->total_harga, 0, ',', '.')
                        );
                    }

                    $struk .= str_repeat("=", 32) . "\n";
                    $struk .= sprintf("TOTAL     : Rp%s\n", number_format($transaksi->total_setelah_diskon, 0, ',', '.'));
                    $struk .= sprintf("BAYAR     : Rp%s\n", number_format($transaksi->total_bayar, 0, ',', '.'));
                    $kembalian = $transaksi->total_bayar - $transaksi->total_setelah_diskon;
                    $struk .= sprintf("KEMBALI   : Rp%s\n", number_format($kembalian, 0, ',', '.'));
                    $struk .= "Metode    : " . ($transaksi->metodePembayaran->nama_metode ?? '-') . "\n";
                    $struk .= "===========================\n";
                    $struk .= "~ Terima Kasih ~\n";
                    $struk .= "Barang yang sudah dibeli\n";
                    $struk .= "tidak dapat dikembalikan.\n\n\n\n\n";

                    // Kirim ke CUPS dengan format string penuh
                    exec("echo '$struk' | lp -d $printerName -o raw");

                    return back()->with('success', 'Struk berhasil dicetak!');
                }
            } else {
                throw new \Exception("Sistem operasi tidak didukung.");
            }

            // 🔹 INISIALISASI PRINTER
            $printer = new Printer($connector);

            // 🔹 Cetak Logo
            if ($toko->logo && file_exists(public_path('storage/'.$toko->logo))) {
                $logo = EscposImage::load(public_path('storage/'.$toko->logo), false);
                $printer->setJustification(Printer::JUSTIFY_CENTER);
                $printer->graphics($logo);
            }

            // 🔹 Cetak Detail Struk
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->setEmphasis(true);
            $printer->text(strtoupper($toko->nama_toko) . "\n");
            $printer->setEmphasis(false);
            $printer->text($toko->alamat . "\n");
            $printer->text("Telp: " . $toko->telepon . "\n");
            $printer->text(date('d/m/Y H:i') . "\n");
            $printer->feed();

            // 🔹 Cetak Info Transaksi
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text("Kode: " . $transaksi->nota_transaksi . "\n");
            $printer->text("Kasir: " . $transaksi->user->name . "\n");
            $printer->text(str_repeat("-", 32) . "\n");

            // 🔹 Detail Barang
            foreach ($transaksi->detailTransaksi as $item) {
                $printer->text($item->produk->nama_produk . "\n");
                $line = sprintf(
                    "%-3s x %-8s Rp%-10s\n",
                    $item->jumlah,
                    number_format($item->harga_satuan, 0, ',', '.'),
                    number_format($item->total_harga, 0, ',', '.')
                );
                $printer->text($line);
            }

            // 🔹 Ringkasan Pembayaran
            $printer->text(str_repeat("=", 32) . "\n");
            $printer->text(sprintf("TOTAL     : Rp%s\n", number_format($transaksi->total_setelah_diskon, 0, ',', '.')));
            $printer->text(sprintf("BAYAR     : Rp%s\n", number_format($transaksi->total_bayar, 0, ',', '.')));
            $kembalian = $transaksi->total_bayar - $transaksi->total_setelah_diskon;
            $printer->text(sprintf("KEMBALI   : Rp%s\n", number_format($kembalian, 0, ',', '.')));
            $printer->text("Metode    : " . ($transaksi->metodePembayaran->nama_metode ?? '-') . "\n");

            $printer->feed();
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text("~ Terima Kasih ~\n");
            $printer->text("Barang yang sudah dibeli\n");
            $printer->text("tidak dapat dikembalikan.\n");

            $printer->feed(3);
            $printer->cut();
            $printer->close();

            return back()->with('success', 'Struk berhasil dicetak!');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mencetak struk: ' . $e->getMessage());
        }
    }
}
