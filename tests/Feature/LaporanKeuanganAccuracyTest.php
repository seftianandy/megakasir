<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use App\Models\User;
use App\Models\KategoriProduk;
use App\Models\SatuanProduk;
use App\Models\Supplier;
use App\Models\Produk;
use App\Models\Pelanggan;
use App\Models\MetodePembayaran;
use App\Models\Transaksi;
use App\Models\DetailTransaksi;
use App\Models\StokMasuk;
use App\Models\Pengeluaran;
use App\Models\PembayaranKasbon;
use App\Filament\Clusters\Pelaporan\Pages\LaporanKeuangan;
use App\Filament\Clusters\Pelaporan\Pages\LaporanNeraca;
use App\Filament\Widgets\ArusKasWidget;

uses(RefreshDatabase::class);

beforeEach(function () {
    // JurnalService (dipanggil otomatis oleh StokMasuk/DetailTransaksi/Pengeluaran)
    // butuh Chart of Accounts ini sudah ada.
    foreach ([
        ['kode' => '101', 'nama' => 'Kas', 'tipe' => 'aset'],
        ['kode' => '103', 'nama' => 'Persediaan', 'tipe' => 'aset'],
        ['kode' => '301', 'nama' => 'Modal', 'tipe' => 'modal'],
        ['kode' => '401', 'nama' => 'Penjualan', 'tipe' => 'pendapatan'],
        ['kode' => '501', 'nama' => 'Beban Operasional', 'tipe' => 'beban'],
        ['kode' => '502', 'nama' => 'HPP', 'tipe' => 'beban'],
    ] as $akun) {
        \App\Models\Akun::create($akun);
    }
});

/**
 * Helper: buat master data minimal (user, kategori, satuan, supplier, metode, pelanggan, produk).
 */
function buatMasterData(): array
{
    $user = User::factory()->create();

    $kategori = KategoriProduk::create(['nama_kategori' => 'Umum']);
    $satuan = SatuanProduk::create(['nama_satuan' => 'Pcs']);
    $supplier = Supplier::create([
        'name' => 'Supplier Test',
        'alamat' => 'Jl. Test',
        'telepon' => '0800000000',
        'keterangan' => '-',
    ]);
    $metode = MetodePembayaran::create([
        'nama_metode' => 'Tunai',
        'aktif' => true,
        'is_cash' => true,
    ]);
    $pelanggan = Pelanggan::create(['nama' => 'Pelanggan Test']);

    $produk = Produk::create([
        'nama_produk' => 'Produk Test',
        'kategori_produk_id' => $kategori->id,
        'satuan_produk_id' => $satuan->id,
        'supplier_id' => $supplier->id,
        'harga_beli' => 10000,
        'harga_jual' => 15000,
    ]);

    return compact('user', 'kategori', 'satuan', 'supplier', 'metode', 'pelanggan', 'produk');
}

function buatStokMasuk(array $m, int $jumlah, float $hargaBeli, $tanggal): StokMasuk
{
    return StokMasuk::create([
        'produk_id' => $m['produk']->id,
        'jumlah' => $jumlah,
        'satuan_id' => $m['satuan']->id,
        'tanggal_masuk' => $tanggal,
        'harga_beli' => $hargaBeli,
        'user_id' => $m['user']->id,
    ]);
}

/**
 * Buat transaksi (lunas atau kasbon) lengkap dengan detail transaksi (memicu FIFO asli).
 */
function buatTransaksi(array $m, string $statusPembayaran, float $grandTotal, float $totalBayarAwal, int $qty, $tanggal): Transaksi
{
    $sisaPembayaran = max(0, $grandTotal - $totalBayarAwal);

    $trx = Transaksi::create([
        'user_id' => $m['user']->id,
        'pelanggan_id' => $m['pelanggan']->id,
        'metode_pembayaran_id' => $m['metode']->id,
        'diskon' => 0,
        'total_setelah_diskon' => $grandTotal,
        'total_bayar' => $totalBayarAwal,
        'subtotal' => $grandTotal,
        'grand_total' => $grandTotal,
        'sisa_pembayaran' => $sisaPembayaran,
        'nota_transaksi' => 'TRX-' . uniqid(),
        'tanggal_transaksi' => $tanggal,
        'status_pembayaran' => $statusPembayaran,
        'status_transaksi' => 'selesai',
    ]);

    DetailTransaksi::create([
        'transaksi_id' => $trx->id,
        'produk_id' => $m['produk']->id,
        'jumlah' => $qty,
        'harga_satuan' => $grandTotal / $qty,
        'total_harga' => $grandTotal,
        'total_akhir' => $grandTotal,
        'satuan_id' => $m['satuan']->id,
    ]);

    // Jika kasbon/cicilan dengan DP, KasirApiController juga mencatat DP sebagai PembayaranKasbon pertama
    if ($statusPembayaran !== 'lunas' && $totalBayarAwal > 0) {
        $trx->pembayaranKasbon()->create([
            'pelanggan_id' => $m['pelanggan']->id,
            'jumlah_bayar' => $totalBayarAwal,
            'metode_pembayaran_id' => $m['metode']->id,
            'user_id' => $m['user']->id,
            'status' => 'sebagian',
            'catatan' => 'Pembayaran pertama',
            'tanggal_bayar' => $tanggal,
        ]);
    }

    return $trx->refresh();
}

// ===================================================================
// BUG #1: Pelunasan kasbon/cicilan harus tercatat sebagai kas masuk
// pada tanggal pembayaran aktual, tanpa double-count dengan bucket lunas.
// ===================================================================

test('pelunasan kasbon susulan tercatat sebagai pemasukan di LaporanKeuangan', function () {
    $m = buatMasterData();
    buatStokMasuk($m, 1000, 10000, '2026-06-01');

    // DP 30.000 saat transaksi 1 Juni, sisa 70.000 dilunasi 15 Juni
    $trx = buatTransaksi($m, 'kasbon', 100000, 30000, 10, '2026-06-01 10:00:00');

    PembayaranKasbon::create([
        'transaksi_id' => $trx->id,
        'pelanggan_id' => $m['pelanggan']->id,
        'jumlah_bayar' => 70000,
        'metode_pembayaran_id' => $m['metode']->id,
        'user_id' => $m['user']->id,
        'status' => 'lunas',
        'tanggal_bayar' => '2026-06-15 10:00:00',
    ]);

    // Transaksi kini lunas penuh (status_pembayaran ikut berubah otomatis)
    expect($trx->refresh()->status_pembayaran)->toBe('lunas');

    $page = new LaporanKeuangan();
    $page->tanggal_mulai = '2026-06-01';
    $page->tanggal_akhir = '2026-06-15';

    // Pemasukan kasbon = DP + pelunasan = 100.000 (bukan cuma DP 30.000)
    expect($page->pemasukanKasbon)->toEqual(100000.0);

    // Pemasukan penjualan (lunas) TIDAK boleh ikut menghitung transaksi ini lagi
    // (sudah dihitung penuh di atas) -- mencegah double count saat status berubah jadi lunas
    expect($page->pemasukanPenjualan)->toEqual(0.0);

    // Total pemasukan keseluruhan harus tetap 100.000, bukan 130.000
    expect($page->totalPemasukan)->toEqual(100000.0);
});

test('pelunasan kasbon tercatat di Kas LaporanNeraca tanpa double count', function () {
    $m = buatMasterData();
    buatStokMasuk($m, 1000, 10000, '2026-06-01');

    $trx = buatTransaksi($m, 'kasbon', 100000, 30000, 10, '2026-06-01 10:00:00');

    PembayaranKasbon::create([
        'transaksi_id' => $trx->id,
        'pelanggan_id' => $m['pelanggan']->id,
        'jumlah_bayar' => 70000,
        'metode_pembayaran_id' => $m['metode']->id,
        'user_id' => $m['user']->id,
        'status' => 'lunas',
        'tanggal_bayar' => '2026-06-15 10:00:00',
    ]);

    $page = new LaporanNeraca();
    $page->tanggal = '2026-06-15';

    // Piutang harus 0 karena sudah lunas semua
    expect($page->piutang)->toEqual(0.0);

    // Kas: pembelian stok 1000*10000 = 10.000.000 keluar, penjualan 100.000 masuk
    // (bukan cuma 30.000 DP yang sebelumnya tercatat di total_bayar)
    expect($page->kas)->toEqual(100000.0 - 10000000.0);
});

test('kas masuk di ArusKasWidget mencakup pelunasan kasbon tanpa double count', function () {
    $m = buatMasterData();
    buatStokMasuk($m, 1000, 10000, '2026-06-01');

    $trx = buatTransaksi($m, 'kasbon', 100000, 30000, 10, '2026-06-01 10:00:00');

    PembayaranKasbon::create([
        'transaksi_id' => $trx->id,
        'pelanggan_id' => $m['pelanggan']->id,
        'jumlah_bayar' => 70000,
        'metode_pembayaran_id' => $m['metode']->id,
        'user_id' => $m['user']->id,
        'status' => 'lunas',
        'tanggal_bayar' => now()->toDateString() . ' 10:00:00',
    ]);

    $widget = new ArusKasWidget();
    $stats = invokeProtected($widget, 'getStats');

    $kasMasuk = readStatValue($stats[0]);

    // Format Rupiah, contoh "Rp 100.000"
    expect($kasMasuk)->toContain('100.000');
    expect($kasMasuk)->not->toContain('130.000');
});

// ===================================================================
// BUG #3: Pembelian stok yang belum terjual tidak boleh mengurangi Kas dua kali
// ===================================================================

test('pembelian stok yang belum terjual tidak double-counted di Kas (Total Aktiva tetap)', function () {
    $m = buatMasterData();

    // Beli 100 unit @ 10.000 = 1.000.000, belum ada penjualan sama sekali
    buatStokMasuk($m, 100, 10000, '2026-06-01');

    $page = new LaporanNeraca();
    $page->tanggal = '2026-06-01';

    expect($page->persediaanBarang)->toEqual(1000000.0);
    // Kas berkurang HANYA sebesar uang yang benar2 dibayar untuk pembelian (1x, bukan 2x)
    expect($page->kas)->toEqual(-1000000.0);
    // Total Aktiva tidak berubah: uang kas berubah jadi persediaan, net worth tetap 0
    expect($page->totalAktiva)->toEqual(0.0);
});

test('stok yang rusak/expired (write-off) tidak mengurangi Kas karena bukan transaksi tunai', function () {
    $m = buatMasterData();
    $batch = buatStokMasuk($m, 100, 10000, '2026-06-01');

    \App\Models\StokKeluar::create([
        'produk_id' => $m['produk']->id,
        'stok_masuk_id' => $batch->id,
        'jumlah' => 10,
        'keterangan' => 'expired',
        'tanggal_keluar' => '2026-06-02',
        'user_id' => $m['user']->id,
    ]);

    $page = new LaporanNeraca();
    $page->tanggal = '2026-06-02';

    // Kas TIDAK berkurang akibat write-off (tetap -1.000.000 dari pembelian awal saja)
    expect($page->kas)->toEqual(-1000000.0);
    // Persediaan turun karena 10 unit hilang/rusak (90 unit sisa * 10.000)
    expect($page->persediaanBarang)->toEqual(900000.0);
    // Total Aktiva turun 100.000 — kerugian riil akibat barang rusak, bukan akibat kas
    expect($page->totalAktiva)->toEqual(-100000.0);
});

// ===================================================================
// BUG #2: Validasi Neraca Balance tidak lagi tautologi
// ===================================================================

test('Total Modal dihitung independen dari komponennya, dan neraca tetap balance untuk data yang konsisten', function () {
    $m = buatMasterData();
    buatStokMasuk($m, 1000, 10000, '2026-06-01'); // beli 1000 unit @10.000 = 10.000.000 kas keluar

    // Jual 10 unit @ 15.000 = 150.000, HPP 10*10.000=100.000 -> laba kotor 50.000
    buatTransaksi($m, 'lunas', 150000, 150000, 10, '2026-06-05 10:00:00');

    $page = new LaporanNeraca();
    $page->tanggal = '2026-06-05';

    // Tanpa opening balance & tanpa beban operasional: modalAwal=0, labaDitahan=labaKotor=50.000
    expect($page->modalAwal)->toEqual(0.0);
    expect($page->labaDitahan)->toEqual(50000.0);

    // Total Modal = modalAwal + labaDitahan - penarikanModal (dihitung dari komponen, bukan plug)
    expect($page->totalModal)->toEqual($page->modalAwal + $page->labaDitahan - $page->penarikanModal);
    expect($page->totalModal)->toEqual(50000.0);

    // Kas: -10.000.000 (beli) + 150.000 (jual) = -9.850.000
    // Persediaan: 990 unit sisa * 10.000 = 9.900.000
    // Total Aktiva = -9.850.000 + 0 (piutang) + 9.900.000 = 50.000
    expect($page->totalAktiva)->toEqual(50000.0);

    // Karena dihitung independen (bukan plug), neraca tetap balance untuk data yang konsisten --
    // ini BUKAN kebetulan/tautologi, melainkan karena pembukuan riil memang seimbang.
    expect($page->totalAktiva)->toEqual($page->totalPassiva);
    expect($page->neracaBalance)->toBeTrue();
});

test('neracaBalance bisa mendeteksi data yang benar-benar tidak seimbang (bukan tautologi lagi)', function () {
    // Utang 500.000 "tercatat" di opening balance, tapi TIDAK ada aktiva (kas/piutang/persediaan)
    // yang menyeimbanginya sama sekali -- data yang sengaja dibuat tidak konsisten.
    // Insert lewat DB::table() langsung karena model OpeningBalance menolak data tidak
    // seimbang saat create() -- di sini kita mensimulasikan data korup/tidak konsisten
    // yang seharusnya BISA terdeteksi oleh getNeracaBalanceProperty().
    \Illuminate\Support\Facades\DB::table('opening_balances')->insert([
        'tanggal_cutoff' => '2026-01-01',
        'modal_awal' => 0,
        'kas_awal' => 0,
        'piutang_awal' => 0,
        'persediaan_awal' => 0,
        'utang_awal' => 500000,
        'laba_ditahan_awal' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $page = new LaporanNeraca();
    $page->tanggal = '2026-06-05';

    expect($page->totalAktiva)->toEqual(0.0);
    expect($page->totalKewajiban)->toEqual(500000.0);
    expect($page->totalModal)->toEqual(0.0);
    expect($page->totalPassiva)->toEqual(500000.0);

    // Sebelum perbaikan, totalModal = totalAktiva - totalKewajiban (plug) membuat
    // totalPassiva selalu = totalAktiva sehingga neracaBalance SELALU true. Sekarang
    // dengan totalModal dihitung independen, ketidakseimbangan ini benar-benar terdeteksi.
    expect($page->neracaBalance)->toBeFalse();
    expect($page->selisih)->toEqual(-500000.0);
});

// ===================================================================
// BUG #4: Pengeluaran operasional (format lama) tidak boleh dihitung 2x
// di ArusKasWidget akibat kolom jumlah & jumlah_pengeluaran disinkronkan.
// ===================================================================

test('pengeluaran operasional format lama tidak dihitung dua kali di ArusKasWidget', function () {
    $m = buatMasterData();

    // Dibuat lewat field lama saja (seperti form PengeluaranResource saat ini)
    Pengeluaran::create([
        'nama_pengeluaran' => 'Listrik',
        'jumlah_pengeluaran' => 50000,
        'tanggal_pengeluaran' => now()->toDateString(),
        'user_id' => $m['user']->id,
    ]);

    $widget = new ArusKasWidget();
    $stats = invokeProtected($widget, 'getStats');
    $kasKeluar = readStatValue($stats[1]);

    expect($kasKeluar)->toContain('50.000');
    expect($kasKeluar)->not->toContain('100.000');
});

// ===================================================================
// BUG #5: Pengeluaran operasional legacy (hanya jumlah_pengeluaran terisi,
// kolom jumlah NULL di DB -- data lama sebelum sync hook ada) tidak boleh
// hilang dari LaporanNeraca::labaDitahan.
// ===================================================================

test('beban operasional legacy (kolom jumlah NULL di DB) tetap terhitung di Laba Ditahan', function () {
    $m = buatMasterData();
    buatStokMasuk($m, 1000, 10000, '2026-06-01');
    buatTransaksi($m, 'lunas', 150000, 150000, 10, '2026-06-05 10:00:00');

    // Simulasikan data LAMA: insert langsung ke DB tanpa lewat Eloquent,
    // sehingga sync hook (yang mem-backfill kolom jumlah) tidak pernah berjalan.
    \Illuminate\Support\Facades\DB::table('pengeluarans')->insert([
        'nama_pengeluaran' => 'Gaji (data lama)',
        'jumlah_pengeluaran' => 20000,
        'jumlah' => null,
        'tanggal_pengeluaran' => '2026-06-06',
        'tanggal' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $page = new LaporanNeraca();
    $page->tanggal = '2026-06-06';

    // labaKotor 50.000 - bebanOperasional 20.000 (legacy) = 30.000
    expect($page->labaDitahan)->toEqual(30000.0);
});

// ===================================================================
// Helpers reflection (Stat::$value & metode protected getStats() tidak publik)
// ===================================================================

function invokeProtected(object $object, string $method, array $args = [])
{
    $ref = new ReflectionMethod($object, $method);
    $ref->setAccessible(true);
    return $ref->invokeArgs($object, $args);
}

function readStatValue(\Filament\Widgets\StatsOverviewWidget\Stat $stat): string
{
    $ref = new ReflectionProperty($stat, 'value');
    $ref->setAccessible(true);
    return (string) $ref->getValue($stat);
}

