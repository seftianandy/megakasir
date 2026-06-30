<?php

namespace App\Filament\Resources\StokKeluarResource\Pages;

use App\Filament\Resources\StokKeluarResource;
use App\Filament\Widgets\ProdukKadaluarsaWidget;
use App\Models\NotaPembelian;
use App\Models\StokKeluar;
use App\Models\StokMasuk;
use App\Models\Supplier;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;

class CreateStokKeluar extends Page implements HasForms
{
    use InteractsWithForms, WithPagination;

    protected static string $resource = StokKeluarResource::class;
    protected static string $view     = 'filament.resources.stok-keluar.pages.create-stok-keluar';
    protected static ?string $title   = 'Tambah Stok Keluar';

    // ─── State ────────────────────────────────────────────────────────────────

    public ?int  $selectedNotaId = null;
    public array $keranjang      = [];
    public int   $editingIndex   = -1;

    // Filters
    public ?string $filterDari        = null;
    public ?string $filterSampai      = null;
    public ?string $filterSupplier    = '';
    public string  $filterKadaluarsa  = '';
    public int     $notaPerPage    = 15;

    // Tanpa nota
    public bool   $showTanpaNota              = false;
    public string $filterTanpaNotaProduk      = '';
    public int    $tanpaNotaPerPage           = 15;

    // Per-row input state (indexed by stok_masuk_id)
    public array $rowInput = [];
    public array $manualKeterangan = [];

    // ─── Mount ────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        // Reset row inputs
        $this->rowInput = [];
        $this->manualKeterangan = [];

        // Datang dari aksi "Tambah Stok Keluar" di laporan kadaluarsa — langsung
        // buka nota terkait & pre-isi kategori "Kedaluwarsa" untuk batch tersebut.
        $stokMasukId = request()->query('stok_masuk_id');
        if ($stokMasukId) {
            $sm = StokMasuk::find((int) $stokMasukId);
            if ($sm) {
                if ($sm->nota_pembelian_id) {
                    $this->selectedNotaId = $sm->nota_pembelian_id;
                } else {
                    $this->showTanpaNota = true;
                }
                $this->rowInput[$sm->id]['kategori_keluar'] = 'Kedaluwarsa';
                $this->autoFillKeterangan($sm->id);
                $this->dispatch('scroll-to-detail-keluar');
            }
        }
    }

    // ─── Header Actions ───────────────────────────────────────────────────────

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Daftar')
                ->url(StokKeluarResource::getUrl('index'))
                ->color('gray')
                ->icon('heroicon-o-arrow-left'),
        ];
    }

    // ─── Widgets ──────────────────────────────────────────────────────────────

    public function getHeaderWidgets(): array
    {
        return [
            ProdukKadaluarsaWidget::class,
        ];
    }

    // ─── Data: Tabel Nota ─────────────────────────────────────────────────────

    public function getNotasProperty()
    {
        $query = NotaPembelian::query()
            ->where('status', NotaPembelian::STATUS_SELESAI)
            ->whereHas('stokMasuks', fn ($q) => $q->where('sisa_terkecil', '>', 0))
            ->withCount('stokMasuks')
            ->with(['supplier', 'stokMasuks.produk.supplier'])
            ->withSum('stokMasuks as total_nilai_item', DB::raw('jumlah * harga_beli'))
            ->withExists([
                'stokMasuks as has_sudah_kadaluarsa' => fn ($q) => $q->sudahKadaluarsa(),
                'stokMasuks as has_mendekati_kadaluarsa' => fn ($q) => $q->mendekatiKadaluarsa(),
            ]);

        if ($this->filterDari) {
            $query->whereDate('tanggal_selesai', '>=', $this->filterDari);
        }
        if ($this->filterSampai) {
            $query->whereDate('tanggal_selesai', '<=', $this->filterSampai);
        }
        if ($this->filterSupplier !== '' && $this->filterSupplier !== null) {
            $query->where('supplier_id', $this->filterSupplier);
        }
        if ($this->filterKadaluarsa === 'mendekati') {
            $query->whereHas('stokMasuks', fn ($q) => $q->mendekatiKadaluarsa());
        } elseif ($this->filterKadaluarsa === 'sudah') {
            $query->whereHas('stokMasuks', fn ($q) => $q->sudahKadaluarsa());
        }

        return $query->orderByDesc('tanggal_selesai')
            ->orderByDesc('id')
            ->paginate($this->notaPerPage, ['*'], 'nota_page');
    }

    public function getSuppliersProperty()
    {
        return Supplier::orderBy('name')->pluck('name', 'id');
    }

    // ─── Data: Detail Produk ──────────────────────────────────────────────────

    public function getDetailItemsProperty()
    {
        if (!$this->selectedNotaId) return collect();

        return StokMasuk::query()
            ->where('nota_pembelian_id', $this->selectedNotaId)
            ->where('sisa_terkecil', '>', 0)
            ->with(['produk.satuanProduk', 'produk.hargaEceranAktif.satuanEceran', 'produk.hargaEceranAktif.satuanPaket', 'satuan'])
            ->orderBy('id')
            ->get();
    }

    public function getSelectedNotaProperty(): ?NotaPembelian
    {
        if (!$this->selectedNotaId) return null;
        return NotaPembelian::with(['supplier'])->find($this->selectedNotaId);
    }

    public function getDetailItemsTanpaNotaProperty()
    {
        if (!$this->showTanpaNota) return null;

        $query = StokMasuk::query()
            ->whereNull('nota_pembelian_id')
            ->where('sisa_terkecil', '>', 0)
            ->with(['produk.satuanProduk', 'produk.hargaEceranAktif.satuanEceran', 'produk.hargaEceranAktif.satuanPaket', 'satuan']);

        if ($this->filterTanpaNotaProduk) {
            $keyword = strtolower($this->filterTanpaNotaProduk);
            $query->whereHas('produk', fn ($q) => $q
                ->whereRaw('LOWER(nama_produk) LIKE ?', ["%{$keyword}%"])
                ->orWhereRaw('LOWER(kode_produk) LIKE ?', ["%{$keyword}%"])
                ->orWhereRaw('LOWER(barcode) LIKE ?', ["%{$keyword}%"])
            );
        }

        return $query->orderBy('tanggal_masuk')->paginate($this->tanpaNotaPerPage, ['*'], 'tanpa_nota_page');
    }

    // ─── Actions ──────────────────────────────────────────────────────────────

    public function selectNota(int $notaId): void
    {
        $this->selectedNotaId = ($this->selectedNotaId === $notaId) ? null : $notaId;

        if ($this->selectedNotaId) {
            $this->dispatch('scroll-to-detail-keluar');
        }
    }

    public function toggleTanpaNota(): void
    {
        $this->showTanpaNota = !$this->showTanpaNota;

        if ($this->showTanpaNota) {
            $this->dispatch('scroll-to-detail-keluar');
        }
    }

    public function addToKeranjang(int $stokMasukId): void
    {
        $sm = StokMasuk::with(['produk.satuanProduk', 'produk.hargaEceranAktif.satuanEceran', 'produk.hargaEceranAktif.satuanPaket', 'satuan'])->find($stokMasukId);
        if (!$sm) {
            Notification::make()->title('Data stok tidak ditemukan')->danger()->send();
            return;
        }

        $produk = $sm->produk;
        $input  = $this->rowInput[$stokMasukId] ?? [];
        $kategori = $input['kategori_keluar'] ?? '';
        $keterangan = $input['keterangan'] ?? '';

        $info = $this->getSisaInfo($sm);
        $maxQty = $info['max_qty'];

        // Hitung jumlah (dalam satuan terkecil) dari input — konversi paket+eceran jika produk punya multi-satuan
        if ($info['has_konversi']) {
            $jumlahPaket  = (int) ($input['jumlah_paket'] ?? 0);
            $jumlahEceran = (int) ($input['jumlah_eceran'] ?? 0);
            $jumlah = ($jumlahPaket * $info['jumlah_per_paket']) + $jumlahEceran;
        } else {
            $jumlah = (int) ($input['jumlah'] ?? 0);
        }

        if ($jumlah < 1) {
            Notification::make()->title('Jumlah harus minimal 1')->warning()->send();
            return;
        }
        if ($jumlah > $maxQty) {
            // Auto-clamp ke sisa stok maksimal (sudah di-clamp di updated() hook,
            // ini sebagai safety net jika somehow masih lolos)
            $jumlah = $maxQty;
            if ($info['has_konversi']) {
                $jumlahPaket  = (int) floor($maxQty / $info['jumlah_per_paket']);
                $jumlahEceran = $maxQty - ($jumlahPaket * $info['jumlah_per_paket']);
                $input['jumlah_paket']  = $jumlahPaket;
                $input['jumlah_eceran'] = $jumlahEceran;
            }
        }
        if (!$kategori) {
            Notification::make()->title('Pilih kategori stok keluar')->warning()->send();
            return;
        }

        // Label tampilan jumlah yang dikeluarkan (pakai format konversi jika ada)
        if ($info['has_konversi']) {
            $jumlahDisplay = $produk->konversiDariSatuanTerkecil($jumlah, $info['satuan_paket_id'])['display']
                ?? ($jumlah . ' ' . $info['satuan_label']);
        } else {
            $jumlahDisplay = $jumlah . ' ' . $info['satuan_label'];
        }

        $row = [
            'stok_masuk_id' => $stokMasukId,
            'produk_id'     => $produk->id,
            'produk_label'  => ($produk->kode_produk ? $produk->kode_produk . ' - ' : '') . $produk->nama_produk,
            'jumlah'        => $jumlah,
            'jumlah_display' => $jumlahDisplay,
            'max_jumlah'    => $maxQty,
            'satuan_label'  => $info['satuan_label'],
            'harga_beli'    => (float) ($sm->harga_beli ?? 0),
            'kategori_keluar' => $kategori,
            'keterangan'    => $keterangan,
        ];

        // Check if same stok_masuk_id already in cart
        $existingIdx = null;
        foreach ($this->keranjang as $i => $item) {
            if ($item['stok_masuk_id'] === $stokMasukId) {
                $existingIdx = $i;
                break;
            }
        }

        if ($existingIdx !== null) {
            $this->keranjang[$existingIdx] = $row;
            Notification::make()->title('Item diperbarui di keranjang')->success()->send();
        } else {
            $this->keranjang[] = $row;
            Notification::make()->title('Produk ditambahkan ke keranjang')->success()->send();
        }

        // Reset row input
        unset($this->rowInput[$stokMasukId]);
        unset($this->manualKeterangan[$stokMasukId]);
    }

    public function removeKeranjangItem(int $index): void
    {
        if (isset($this->keranjang[$index])) {
            $nama = $this->keranjang[$index]['produk_label'];
            array_splice($this->keranjang, $index, 1);
            Notification::make()->title("'{$nama}' dihapus dari keranjang")->info()->send();
        }
    }

    public function resetFilter(): void
    {
        $this->filterDari       = null;
        $this->filterSampai     = null;
        $this->filterSupplier   = '';
        $this->filterKadaluarsa = '';
    }

    // ─── Simpan Semua ─────────────────────────────────────────────────────────

    public function saveAll(): void
    {
        if (empty($this->keranjang)) {
            Notification::make()
                ->title('Keranjang kosong')
                ->body('Tambahkan minimal satu produk ke keranjang sebelum menyimpan.')
                ->warning()->send();
            return;
        }

        $today = now()->format('Y-m-d');
        $saved = 0;

        DB::transaction(function () use ($today, &$saved) {
            foreach ($this->keranjang as $item) {
                StokKeluar::create([
                    'produk_id'       => $item['produk_id'],
                    'kategori_keluar' => $item['kategori_keluar'],
                    'jumlah'          => $item['jumlah'],
                    'keterangan'      => $item['keterangan'] ?: null,
                    'tanggal_keluar'  => $today,
                    'stok_masuk_id'   => $item['stok_masuk_id'],
                    'harga_beli'      => $item['harga_beli'],
                ]);
                $saved++;
            }
        });

        Notification::make()
            ->title('Stok Keluar Berhasil Disimpan')
            ->body($saved . ' item berhasil diproses.')
            ->success()->send();

        $this->redirect(StokKeluarResource::getUrl('index'));
    }

    // ─── Computed ─────────────────────────────────────────────────────────────

    public function getTotalKeranjangProperty(): string
    {
        $total = collect($this->keranjang)->sum(
            fn ($item) => (float) ($item['harga_beli'] ?? 0) * (int) ($item['jumlah'] ?? 0)
        );
        return 'Rp ' . number_format($total, 0, ',', '.');
    }

    public function getTotalQtyKeranjangProperty(): int
    {
        return collect($this->keranjang)->sum('jumlah');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function updated($propertyName, $value): void
    {
        if (str_starts_with($propertyName, 'rowInput.')) {
            $parts = explode('.', $propertyName);
            if (count($parts) === 3 && is_numeric($parts[1])) {
                $stokMasukId = (int) $parts[1];
                $field = $parts[2];

                if ($field === 'keterangan') {
                    $this->manualKeterangan[$stokMasukId] = true;
                } elseif (in_array($field, ['kategori_keluar', 'jumlah', 'jumlah_paket', 'jumlah_eceran'])) {
                    if ($field === 'kategori_keluar' && !$value) {
                        unset($this->manualKeterangan[$stokMasukId]);
                    }

                    // Auto-clamp jumlah jika melebihi sisa stok
                    if (in_array($field, ['jumlah', 'jumlah_paket', 'jumlah_eceran'])) {
                        $this->clampRowInput($stokMasukId, $field);
                    }

                    $currentKategori = $this->rowInput[$stokMasukId]['kategori_keluar'] ?? '';
                    if ($currentKategori && empty($this->manualKeterangan[$stokMasukId])) {
                        $this->autoFillKeterangan($stokMasukId);
                    }
                }
            }
        }
    }

    /**
     * Dipanggil via wire:change dari input jumlah.
     * Lebih reliable daripada updated() hook untuk nested array key
     * yang baru pertama kali dibuat (Livewire tidak selalu fire updated()
     * pada first-change ke key yang belum ada).
     */
    public function clampJumlah(int $stokMasukId, string $field): void
    {
        $this->clampRowInput($stokMasukId, $field);
    }

    /**
     * Clamp input jumlah agar tidak melebihi sisa stok.
     * Jika melebihi, set ke nilai maksimum dan tampilkan notifikasi.
     */
    protected function clampRowInput(int $stokMasukId, string $field): void
    {
        $sm = StokMasuk::find($stokMasukId);
        if (!$sm) return;

        $info = $this->getSisaInfo($sm);
        $maxQty = $info['max_qty'];

        if ($info['has_konversi']) {
            $jumlahPaket  = (int) ($this->rowInput[$stokMasukId]['jumlah_paket'] ?? 0);
            $jumlahEceran = (int) ($this->rowInput[$stokMasukId]['jumlah_eceran'] ?? 0);
            $total = ($jumlahPaket * $info['jumlah_per_paket']) + $jumlahEceran;

            if ($total > $maxQty) {
                if ($field === 'jumlah_paket') {
                    // Clamp paket, biarkan eceran tetap
                    $maxPaket = (int) floor(($maxQty - $jumlahEceran) / $info['jumlah_per_paket']);
                    $this->rowInput[$stokMasukId]['jumlah_paket'] = max(0, $maxPaket);
                } else {
                    // Clamp eceran, biarkan paket tetap
                    $maxEceran = $maxQty - ($jumlahPaket * $info['jumlah_per_paket']);
                    $this->rowInput[$stokMasukId]['jumlah_eceran'] = max(0, min($jumlahEceran, $maxEceran));
                }

                Notification::make()
                    ->title('Jumlah disesuaikan ke sisa stok maksimal (' . $info['display'] . ')')
                    ->warning()
                    ->send();
            }
        } else {
            $jumlah = (int) ($this->rowInput[$stokMasukId]['jumlah'] ?? 0);
            if ($jumlah > $maxQty) {
                $this->rowInput[$stokMasukId]['jumlah'] = $maxQty;

                Notification::make()
                    ->title('Jumlah disesuaikan ke sisa stok maksimal (' . $info['display'] . ')')
                    ->warning()
                    ->send();
            }
        }
    }

    public function autoFillKeterangan(int $stokMasukId): void
    {
        $input = $this->rowInput[$stokMasukId] ?? [];
        $kategori = $input['kategori_keluar'] ?? '';
        if (!$kategori) {
            return;
        }

        $sm = StokMasuk::with(['produk.satuanProduk', 'produk.hargaEceranAktif.satuanEceran', 'produk.hargaEceranAktif.satuanPaket', 'satuan', 'notaPembelian'])->find($stokMasukId);
        if (!$sm) {
            return;
        }

        $produk = $sm->produk;
        $info = $this->getSisaInfo($sm);

        if ($info['has_konversi']) {
            $jumlahPaket  = (int) ($input['jumlah_paket'] ?? 0);
            $jumlahEceran = (int) ($input['jumlah_eceran'] ?? 0);

            $jumlahParts = [];
            if ($jumlahPaket > 0) {
                $jumlahParts[] = $jumlahPaket . ' ' . $info['satuan_paket_label'];
            }
            if ($jumlahEceran > 0) {
                $jumlahParts[] = $jumlahEceran . ' ' . $info['satuan_label'];
            }
            if (empty($jumlahParts)) {
                $jumlahDisplay = '0 ' . $info['satuan_label'];
            } else {
                $jumlahDisplay = implode(' ', $jumlahParts);
            }
        } else {
            $jumlah = (int) ($input['jumlah'] ?? 0);
            $jumlahDisplay = $jumlah . ' ' . $info['satuan_label'];
        }

        $namaProduk = $produk?->nama_produk ?? '—';
        $noNota = $sm->notaPembelian?->no_nota ?? null;
        $tanggalSekarang = Carbon::now()->translatedFormat('d F Y');

        $notaText = $noNota ? " dalam no nota {$noNota}" : "";
        $keterangan = "Stok keluar atas produk {$namaProduk} dengan kategori {$kategori}{$notaText} dengan jumlah {$jumlahDisplay} pada tanggal {$tanggalSekarang}";

        $this->rowInput[$stokMasukId]['keterangan'] = $keterangan;
    }

    /**
     * Get display info for a StokMasuk's remaining stock.
     *
     * Selalu menyimpan sisa & max dalam satuan terkecil (basis FIFO), tapi jika
     * produk punya >1 jenis satuan jual (mis. pack & pcs), 'display' ditampilkan
     * dalam format gabungan "1 pack + 2 pcs" dan disertai info konversi untuk
     * input ganda (jumlah_paket + jumlah_eceran).
     */
    public function getSisaInfo(StokMasuk $sm): array
    {
        $produk = $sm->produk;
        $sisaTerkecil = (int) ($sm->sisa_terkecil ?? 0);

        if (!$produk) {
            return [
                'display'      => $sisaTerkecil . ' unit',
                'max_qty'      => $sisaTerkecil,
                'satuan_label' => 'unit',
                'has_konversi' => false,
            ];
        }

        // Produk punya >1 jenis satuan jual (mis. pack & pcs)
        if ($produk->has_harga_eceran && $produk->hargaEceranAktif) {
            $he = $produk->hargaEceranAktif;
            $satuanEceranLabel = $he->satuanEceran?->nama_satuan ?? 'pcs';
            $satuanPaketLabel  = $he->satuanPaket?->nama_satuan ?? 'pack';
            $jumlahPerPaket    = (int) $he->jumlah_per_paket;

            $converted = $jumlahPerPaket > 0
                ? $produk->konversiDariSatuanTerkecil($sisaTerkecil, $he->satuan_paket_id)
                : null;

            return [
                'display'           => $converted['display'] ?? ($sisaTerkecil . ' ' . $satuanEceranLabel),
                'max_qty'           => $sisaTerkecil,
                'satuan_label'      => $satuanEceranLabel,
                'has_konversi'      => $jumlahPerPaket > 0,
                'satuan_paket_label' => $satuanPaketLabel,
                'satuan_paket_id'   => $he->satuan_paket_id,
                'jumlah_per_paket'  => $jumlahPerPaket,
            ];
        }

        // Tidak ada konversi — tampilkan dalam satuan produk
        $satuanNama = $sm->satuan?->nama_satuan ?? $produk->satuanProduk?->nama_satuan ?? 'unit';
        return [
            'display'      => $sisaTerkecil . ' ' . $satuanNama,
            'max_qty'      => $sisaTerkecil,
            'satuan_label' => $satuanNama,
            'has_konversi' => false,
        ];
    }
}
