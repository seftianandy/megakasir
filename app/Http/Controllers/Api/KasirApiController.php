<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\MetodePembayaran;
use App\Models\Pelanggan;
use App\Models\KodeDiskon;
use App\Models\PajakPpn;
use App\Models\ShiftKerja;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\TransaksiService;

class KasirApiController extends Controller
{
    protected TransaksiService $transaksiService;

    public function __construct(TransaksiService $transaksiService)
    {
        $this->transaksiService = $transaksiService;
    }

    // ============================================
    // HELPER: Resolve info satuan terkecil
    // ============================================
    /**
     * Menentukan nama satuan yang tepat untuk ditampilkan bersama stok.
     *
     * Karena stok di DB sudah dikonversi ke satuan terkecil,
     * maka nama satuan yang ditampilkan harus satuan terkecil,
     * BUKAN satuan default produk.
     *
     * Contoh:
     *  - Yakult: default=pack, eceran=pcs, isi=5
     *  - Stok di DB = 50 (sudah dalam pcs)
     *  - Harus tampil: "50 pcs" BUKAN "50 pack"
     *
     * @return array{
     *   nama_satuan_terkecil: string,
     *   nama_satuan_default: string,
     *   isi_per_paket: int|null,
     *   stok_dalam_paket: int|null,
     *   stok_display: string
     * }
     */
    private function resolveInfoSatuanStok(Produk $produk): array
    {
        $namaSatuanDefault  = $produk->satuanProduk->nama_satuan ?? '';
        $namaSatuanTerkecil = $namaSatuanDefault;
        $isiPerPaket        = null;
        $stokDalamPaket     = null;

        // Jika produk punya multi-satuan (harga eceran),
        // cari satuan terkecil dari relasi hargaEceranAktif
        if ($produk->has_harga_eceran && $produk->hargaEceranAktif) {

            $hargaEceran = $produk->hargaEceranAktif;

            // Handle jika relasi hasMany (collection) → ambil first
            if ($hargaEceran instanceof \Illuminate\Database\Eloquent\Collection) {
                $hargaEceran = $hargaEceran->first();
            }

            if ($hargaEceran) {
                // Satuan terkecil = satuanEceran (misal: pcs)
                if ($hargaEceran->satuanEceran) {
                    $namaSatuanTerkecil = $hargaEceran->satuanEceran->nama_satuan;
                }

                // Isi per paket untuk konversi tampilan
                $isiPerPaket = $hargaEceran->isi_per_paket ?? null;

                // Hitung stok dalam satuan paket (untuk info tambahan)
                if ($isiPerPaket && $isiPerPaket > 0) {
                    $stokDalamPaket = floor(($produk->stok ?? 0) / $isiPerPaket);
                }
            }
        }

        // Bangun string display yang informatif
        $stok = $produk->stok ?? 0;

        if ($stokDalamPaket !== null && $namaSatuanTerkecil !== $namaSatuanDefault) {
            // Multi-satuan: "50 pcs (10 pack)"
            $stokDisplay = "{$stok} {$namaSatuanTerkecil} ({$stokDalamPaket} {$namaSatuanDefault})";
        } else {
            // Single satuan: "50 pcs"
            $stokDisplay = "{$stok} {$namaSatuanTerkecil}";
        }

        return [
            'nama_satuan_terkecil' => $namaSatuanTerkecil,
            'nama_satuan_default'  => $namaSatuanDefault,
            'isi_per_paket'        => $isiPerPaket,
            'stok_dalam_paket'     => $stokDalamPaket,
            'stok_display'         => $stokDisplay,
        ];
    }

    // ============================================
    // LIST PRODUK
    // ============================================
    public function listProduk()
    {
        try {
            $produks = Produk::with([
                'kategoriProduk',
                'satuanProduk',
                'hargaEceranAktif.satuanPaket',
                'hargaEceranAktif.satuanEceran',
                'diskonKuantitas',
            ])
            ->where('is_active', true)
            ->orderBy('nama_produk')
            ->get()
            ->map(function ($produk) {

                // ✅ Resolve info satuan yang BENAR untuk stok
                $infoSatuan = $this->resolveInfoSatuanStok($produk);

                return [
                    'id'          => $produk->id,
                    'nama_produk' => $produk->nama_produk,
                    'kode_produk' => $produk->kode_produk,
                    'barcode'     => $produk->barcode,
                    'harga_jual'  => $produk->harga_jual,
                    'hpp'         => $produk->harga_beli,
                    'stok'        => $produk->stok,
                    'gambar'      => $produk->gambar
                        ? asset('storage/' . $produk->gambar)
                        : null,
                    'satuan_id'   => $produk->satuan_produk_id,
                    'satuan'      => $produk->satuanProduk,
                    'kategori'    => [
                        'id'            => $produk->kategoriProduk->id ?? null,
                        'nama_kategori' => $produk->kategoriProduk->nama_kategori ?? '',
                    ],

                    // ── Satuan & Stok Display ──────────────────────
                    // Satuan default produk (misal: "pack")
                    'nama_satuan'          => $infoSatuan['nama_satuan_default'],

                    // ✅ Satuan terkecil untuk tampilan stok (misal: "pcs")
                    'nama_satuan_terkecil' => $infoSatuan['nama_satuan_terkecil'],

                    // ✅ String siap tampil: "50 pcs (10 pack)"
                    'stok_display'         => $infoSatuan['stok_display'],

                    // Info konversi
                    'isi_per_paket'        => $infoSatuan['isi_per_paket'],
                    'stok_dalam_paket'     => $infoSatuan['stok_dalam_paket'],

                    // ── Multi-satuan ───────────────────────────────
                    'has_harga_eceran'     => $produk->has_harga_eceran,
                    'has_diskon_kuantitas' => $produk->has_diskon_kuantitas,
                    'harga_eceran_aktif'   => $produk->hargaEceranAktif,
                    'opsi_satuan'          => $produk->opsi_satuan,
                ];
            });

            return response()->json([
                'success' => true,
                'data'    => $produks,
            ]);

        } catch (\Exception $e) {
            Log::error('Error listProduk API: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data produk: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // LIST METODE PEMBAYARAN
    // ============================================
    public function listMetodePembayaran()
    {
        try {
            $metodes = MetodePembayaran::where('aktif', true)
                ->orderBy('nama_metode', 'desc')
                ->get()
                ->map(fn ($m) => [
                    'id'          => $m->id,
                    'nama_metode' => $m->nama_metode,
                    'is_cash'     => (bool) $m->is_cash,
                    'keterangan'  => $m->keterangan ?? '',
                ]);

            return response()->json([
                'success' => true,
                'data'    => $metodes,
            ]);

        } catch (\Exception $e) {
            Log::error('Error listMetodePembayaran API: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat metode pembayaran: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // HITUNG HARGA
    // ============================================
    public function hitungHarga(Request $request)
    {
        $request->validate([
            'produk_id' => 'required|exists:produks,id',
            'jumlah'    => 'required|numeric|min:1',
            'satuan'    => 'required|string',
        ]);

        try {
            $produk = Produk::with([
                'satuanProduk',
                'kategoriProduk',
                'hargaEceranAktif.satuanPaket',
                'hargaEceranAktif.satuanEceran',
            ])->findOrFail($request->produk_id);

            $jumlah = (int) $request->jumlah;
            $satuan = $request->satuan;

            $hasil = $produk->hitungHargaLengkap($jumlah, $satuan);

            if (isset($hasil['error'])) {
                return response()->json([
                    'success' => false,
                    'message' => $hasil['error'],
                ], 422);
            }

            // ✅ Tambahkan info stok dengan satuan yang benar
            $infoSatuan = $this->resolveInfoSatuanStok($produk);

            return response()->json([
                'success' => true,
                'data'    => [
                    'satuan_id'          => $hasil['satuan_id'],
                    'nama_satuan'        => $hasil['nama_satuan'],
                    'tipe_satuan'        => $hasil['tipe_satuan'],
                    'harga_satuan'       => $hasil['harga_satuan'],
                    'jumlah'             => $jumlah,
                    'qty_real'           => $hasil['qty_real'],
                    'subtotal'           => $hasil['subtotal'],
                    'diskon'             => $hasil['diskon'],
                    'total_akhir'        => $hasil['total_akhir'],
                    'hpp'                => $hasil['hpp'],
                    'laba_kotor'         => $hasil['laba_kotor'],
                    'margin_persen'      => $hasil['margin_persen'],
                    'diskon_kuantitas_id'=> $hasil['diskon_kuantitas']->id ?? null,

                    // ✅ Info stok real-time
                    'stok_tersedia'      => $produk->stok,
                    'stok_display'       => $infoSatuan['stok_display'],
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error hitungHarga API: ' . $e->getMessage(), [
                'request' => $request->all(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghitung harga: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // CEK STOK
    // ============================================
    public function cekStok(Request $request)
    {
        $request->validate([
            'produk_id' => 'required|exists:produks,id',
            'qty_real'  => 'required|integer|min:1',
        ]);

        try {
            $produk = Produk::with([
                'kategoriProduk',
                'satuanProduk',
                'hargaEceranAktif.satuanEceran', // ✅ Load untuk resolve satuan
            ])->findOrFail($request->produk_id);

            $isJasa = strtolower(
                $produk->kategoriProduk->nama_kategori ?? ''
            ) === 'jasa';

            if ($isJasa) {
                return response()->json([
                    'success' => true,
                    'data'    => [
                        'available' => true,
                        'stok'      => null,
                        'message'   => 'Produk jasa tidak perlu cek stok',
                    ],
                ]);
            }

            // ✅ Resolve satuan yang benar
            $infoSatuan   = $this->resolveInfoSatuanStok($produk);
            $qtyReal      = (int) $request->qty_real;
            $stokTersedia = $produk->stok ?? 0;
            $available    = $stokTersedia >= $qtyReal;

            // ✅ Pesan dengan nama satuan yang BENAR
            $namaSatuan = $infoSatuan['nama_satuan_terkecil'];

            return response()->json([
                'success' => true,
                'data'    => [
                    'available'    => $available,
                    'stok'         => $stokTersedia,
                    'stok_display' => $infoSatuan['stok_display'],
                    'message'      => $available
                        ? 'Stok tersedia'
                        : "Jumlah total melebihi stok! Sisa: {$stokTersedia} {$namaSatuan}",
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error cekStok API: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'data'    => [
                    'available' => false,
                    'message'   => 'Gagal cek stok: ' . $e->getMessage(),
                ],
            ], 500);
        }
    }

    // ============================================
    // SIMPAN TRANSAKSI
    // ============================================
    public function simpanTransaksi(Request $request)
    {
        $request->validate([
            'pelanggan_id'         => 'nullable|exists:pelanggans,id',
            'metode_pembayaran_id' => 'required|exists:metode_pembayarans,id',
            'shift_id'             => 'required|exists:shift_kerja,id',
            'status_pembayaran'    => 'required|in:lunas,kasbon,cicilan',
            'subtotal'             => 'required|numeric|min:0',
            'grand_total'          => 'required|numeric|min:0',
            'items'                => 'required|array|min:1',
            'items.*.produk_id'    => 'required|exists:produks,id',
            'items.*.jumlah'       => 'required|integer|min:1',
            'items.*.harga_satuan' => 'required|numeric|min:0',
            'items.*.total'        => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {
            $kodeTransaksi = Transaksi::generateKodeTransaksi($request->tanggal_transaksi ?? null);
            $grandTotal    = (float) $request->grand_total;
            $uangDibayar   = (float) ($request->uang_dibayar ?? 0);

            $totalBayar = $request->status_pembayaran === 'lunas'
                ? $grandTotal
                : $uangDibayar;

            $kembalian = $request->status_pembayaran === 'lunas'
                ? max(0, $uangDibayar - $grandTotal)
                : 0;

            $sisaPembayaran = $request->status_pembayaran !== 'lunas'
                ? max(0, $grandTotal - $uangDibayar)
                : 0;

            $headerData = [
                'user_id'              => Auth::id(),
                'pelanggan_id'         => $request->pelanggan_id ?? 1,
                'metode_pembayaran_id' => $request->metode_pembayaran_id,
                'kode_diskon_id'       => $request->kode_diskon_id ?? null,
                'shift_id'             => $request->shift_id,
                'pajak_ppn_id'         => $request->pajak_ppn_id ?? null,

                'diskon'               => 0,
                'total_setelah_diskon' => (float) ($request->total_akhir ?? $grandTotal),
                'total_bayar'          => $totalBayar,

                'subtotal'             => (float) $request->subtotal,
                'total_diskon_produk'  => (float) ($request->total_diskon_produk ?? 0),
                'total_diskon_kode'    => (float) ($request->total_diskon_kode ?? 0),
                'total_diskon'         => (float) ($request->total_diskon ?? 0),
                'nilai_pajak'          => (float) ($request->nilai_pajak ?? 0),
                'grand_total'          => $grandTotal,
                'kembalian'            => $kembalian,
                'sisa_pembayaran'      => $sisaPembayaran,

                'nota_transaksi'    => $kodeTransaksi,
                'tanggal_transaksi' => now(),
                'status_pembayaran' => $request->status_pembayaran,
                'keterangan'        => $request->keterangan ?? 'Transaksi kasir',
                'status_transaksi'  => 'selesai',
            ];

            $detailsData = [];

            foreach ($request->items as $item) {
                $produk = Produk::with('kategoriProduk')
                    ->find($item['produk_id']);

                if (!$produk) {
                    throw new \Exception(
                        "Produk tidak ditemukan: ID {$item['produk_id']}"
                    );
                }

                $isJasa = strtolower(
                    $produk->kategoriProduk->nama_kategori ?? ''
                ) === 'jasa';

                $qtyTerkecil = $produk->konversiKeSatuanTerkecil(
                    $item['jumlah'],
                    $item['satuan_id'] ?? null
                );

                if (!$isJasa) {
                    $stokTersedia = \App\Models\StokMasuk::where('produk_id', $produk->id)
                        ->hasStock()
                        ->sum('sisa_terkecil');

                    if ($stokTersedia < $qtyTerkecil) {
                        // ✅ Pesan error dengan satuan yang benar
                        $infoSatuan = $this->resolveInfoSatuanStok($produk);
                        $namaSatuan = $infoSatuan['nama_satuan_terkecil'];

                        throw new \Exception(
                            "Stok tidak cukup untuk {$produk->nama_produk}. " .
                            "Dibutuhkan: {$qtyTerkecil} {$namaSatuan}, " .
                            "Tersedia: {$stokTersedia} {$namaSatuan}"
                        );
                    }
                }

                $jumlah    = (int) $item['jumlah'];
                $diskonQty = (float) ($item['diskon_qty'] ?? 0);

                $detailsData[] = [
                    'produk_id'    => $produk->id,
                    'nama_produk'  => $item['nama_produk'] ?? $produk->nama_produk,
                    'kode_produk'  => $item['kode_produk'] ?? $produk->kode_produk,
                    'barcode'      => $item['barcode']     ?? $produk->barcode,
                    'satuan_id'    => $item['satuan_id']   ?? null,
                    'nama_satuan'  => $item['nama_satuan'] ?? '',
                    'tipe_satuan'  => $item['tipe_satuan'] ?? 'standar',
                    'jumlah'       => $jumlah,
                    'qty_real'     => $item['qty_real']    ?? $jumlah,
                    'qty_terkecil' => $qtyTerkecil,

                    'harga_satuan'          => (float) $item['harga_satuan'],
                    'nilai_diskon_per_item' => $jumlah > 0 ? $diskonQty / $jumlah : 0,
                    'diskon_kuantitas_id'   => $item['diskon_kuantitas_id'] ?? null,
                    'subtotal'              => (float) $item['subtotal'],
                    'total_diskon'          => $diskonQty,
                    'total_akhir'           => (float) $item['total'],
                    'total_harga'           => (float) $item['total'],

                    'harga_beli_avg' => 0,
                    'total_hpp'      => 0,
                    'laba_kotor'     => 0,
                    'margin_persen'  => 0,
                ];
            }

            $transaksi = $this->transaksiService->buatTransaksi(
                $headerData,
                $detailsData
            );

            if ($request->kode_diskon_id) {
                KodeDiskon::where('id', $request->kode_diskon_id)
                    ->increment('jumlah_terpakai');
            }

            if ($request->status_pembayaran !== 'lunas' && $totalBayar > 0) {
                $transaksi->pembayaranKasbon()->create([
                    'pelanggan_id'         => $request->pelanggan_id ?? 1,
                    'jumlah_bayar'         => $totalBayar,
                    'metode_pembayaran_id' => $request->metode_pembayaran_id,
                    'user_id'              => Auth::id(),
                    'shift_id'             => $request->shift_id,
                    'status'               => 'sebagian',
                    'catatan'              => 'Pembayaran pertama',
                    'tanggal_bayar'        => now(),
                ]);
            }

            DB::commit();

            Log::info('Transaksi berhasil via API', [
                'transaksi_id' => $transaksi->id,
                'kode'         => $kodeTransaksi,
            ]);

            return response()->json([
                'success' => true,
                'data'    => [
                    'id'             => $transaksi->id,
                    'nota_transaksi' => $transaksi->nota_transaksi,
                    'grand_total'    => $transaksi->grand_total,
                    'status'         => $transaksi->status_pembayaran,
                    'kembalian'      => $kembalian,
                ],
                'message' => "Transaksi berhasil! Kode: {$kodeTransaksi}",
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('Gagal simpan transaksi via API', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan transaksi: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // INDEX, SHOW, DATA STRUK
    // ============================================
    public function index(Request $request)
    {
        try {
            $transaksis = Transaksi::with([
                'pelanggan',
                'metodePembayaran',
                'user',
            ])
            ->latest()
            ->paginate($request->per_page ?? 15);

            return response()->json([
                'success' => true,
                'data'    => $transaksis,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $transaksi = Transaksi::with([
                'pelanggan',
                'metodePembayaran',
                'user',
                'detailTransaksi.produk',
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'data'    => $transaksi,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function dataStruk($id)
    {
        try {
            $transaksi = Transaksi::with([
                'user',
                'pelanggan',
                'metodePembayaran',
                'detailTransaksi.produk.satuanProduk',
                'kodeDiskon',
                'pajakPpn',
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'data'    => $transaksi,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }
}
