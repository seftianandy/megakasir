<?php

namespace App\Filament\Resources\StokKeluarResource\Pages;

use App\Filament\Resources\StokKeluarResource;
use App\Filament\Resources\StokKeluarResource\Widgets\StokKeluarStatsWidget;
use App\Models\StokKeluar;
use App\Models\StokMasuk;
use App\Models\Produk;
use App\Models\Supplier;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;

class ListStokKeluars extends Page implements HasForms
{
    use InteractsWithForms, WithPagination;

    protected static string $resource = StokKeluarResource::class;
    protected static string $view     = 'filament.resources.stok-keluar.pages.list-stok-keluars';
    protected static ?string $title   = 'Mutasi Stok Keluar';

    // ─── State ────────────────────────────────────────────────────────────────

    /** Composite key for selected group: "YYYY-MM-DD|kategori" */
    public ?string $selectedGroupKey = null;

    /** Filter tanggal */
    public ?string $filterDari      = null;
    public ?string $filterSampai    = null;
    public ?string $filterKategori  = '';

    /** Jumlah item per halaman untuk tabel grup */
    public int $groupPerPage = 15;

    /** Search tabel detail */
    public string $searchDetail = '';

    // ─── Header Actions ───────────────────────────────────────────────────────

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('download_rekap')
                ->label('Download Rekap')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->modalHeading('Download Rekap Stok Keluar')
                ->modalSubmitActionLabel('Download Excel')
                ->form([
                    Forms\Components\Select::make('kategori_keluar')
                        ->label('Kategori')
                        ->placeholder('Semua Kategori')
                        ->options(StokKeluar::KATEGORI_OPTIONS)
                        ->searchable(),
                    Forms\Components\Select::make('supplier_id')
                        ->label('Supplier')
                        ->placeholder('Semua Supplier')
                        ->options(fn () => Supplier::pluck('name', 'id'))
                        ->searchable()
                        ->preload(),
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\DatePicker::make('dari_tanggal')
                            ->label('Dari Tanggal')
                            ->native(false)
                            ->prefixIcon('heroicon-o-calendar-days'),
                        Forms\Components\DatePicker::make('sampai_tanggal')
                            ->label('Sampai Tanggal')
                            ->native(false)
                            ->prefixIcon('heroicon-o-calendar-days'),
                    ]),
                ])
                ->action(function (array $data) {
                    $kategoriKeluar = $data['kategori_keluar'] ?? null;
                    $supplierId     = $data['supplier_id'] ?? null;
                    $dariTanggal    = $data['dari_tanggal'] ?? null;
                    $sampaiTanggal  = $data['sampai_tanggal'] ?? null;

                    $query = StokKeluar::query()
                        ->with(['produk.supplier', 'produk.satuanProduk', 'produk.hargaEceranAktif.satuanEceran', 'produk.hargaEceranAktif.satuanPaket']);

                    if ($kategoriKeluar) {
                        $query->where('kategori_keluar', $kategoriKeluar);
                    }
                    if ($supplierId) {
                        $query->whereHas('produk', fn ($q) => $q->where('supplier_id', $supplierId));
                    }
                    if ($dariTanggal && $sampaiTanggal) {
                        $query->whereBetween('tanggal_keluar', [$dariTanggal, $sampaiTanggal]);
                    } elseif ($dariTanggal) {
                        $query->where('tanggal_keluar', '>=', $dariTanggal);
                    } elseif ($sampaiTanggal) {
                        $query->where('tanggal_keluar', '<=', $sampaiTanggal);
                    }

                    $stokKeluars  = $query->orderBy('tanggal_keluar', 'desc')->get();
                    $supplierName = $supplierId ? Supplier::find($supplierId)?->name : null;
                    $filters = [
                        'dari_tanggal'    => $dariTanggal    ? Carbon::parse($dariTanggal)->format('d/m/Y')    : null,
                        'sampai_tanggal'  => $sampaiTanggal  ? Carbon::parse($sampaiTanggal)->format('d/m/Y')  : null,
                        'kategori_label'  => $kategoriKeluar ? (StokKeluar::KATEGORI_OPTIONS[$kategoriKeluar] ?? $kategoriKeluar) : null,
                        'supplier_name'   => $supplierName,
                    ];

                    return \Maatwebsite\Excel\Facades\Excel::download(
                        new \App\Exports\RekapStokKeluarExport($stokKeluars, $filters),
                        'rekap-stok-keluar-' . now()->format('Y-m-d') . '.xlsx'
                    );
                }),

            Actions\Action::make('create')
                ->label('Tambah Stok Keluar')
                ->icon('heroicon-o-plus')
                ->url(StokKeluarResource::getUrl('create')),
        ];
    }

    // ─── Widgets ──────────────────────────────────────────────────────────────

    public function getHeaderWidgets(): array
    {
        return [
            StokKeluarStatsWidget::class,
        ];
    }

    // ─── Data: Tabel Grup ─────────────────────────────────────────────────────

    public function getGroupsProperty()
    {
        $query = StokKeluar::query()
            ->select(
                'tanggal_keluar',
                'kategori_keluar',
                DB::raw('COUNT(*) as item_count'),
                DB::raw('SUM(jumlah) as total_jumlah'),
                DB::raw('SUM(jumlah * COALESCE(harga_beli, 0)) as total_kerugian')
            )
            ->groupBy('tanggal_keluar', 'kategori_keluar');

        if ($this->filterDari) {
            $query->whereDate('tanggal_keluar', '>=', $this->filterDari);
        }
        if ($this->filterSampai) {
            $query->whereDate('tanggal_keluar', '<=', $this->filterSampai);
        }
        if ($this->filterKategori !== '' && $this->filterKategori !== null) {
            $query->where('kategori_keluar', $this->filterKategori);
        }

        return $query->orderByDesc('tanggal_keluar')
            ->orderBy('kategori_keluar')
            ->paginate($this->groupPerPage, ['*'], 'group_page');
    }

    public function getKategoriOptionsProperty(): array
    {
        return StokKeluar::KATEGORI_OPTIONS;
    }

    // ─── Data: Tabel Detail ───────────────────────────────────────────────────

    public function getDetailItemsProperty()
    {
        if (!$this->selectedGroupKey) return collect();

        [$tanggal, $kategori] = $this->parseGroupKey($this->selectedGroupKey);

        $query = StokKeluar::query()
            ->whereDate('tanggal_keluar', $tanggal)
            ->with([
                'produk.satuanProduk',
                'produk.kategoriProduk',
                'produk.supplier',
                'stokMasuk.satuan',
                'produk.hargaEceranAktif.satuanEceran',
                'produk.hargaEceranAktif.satuanPaket'
            ]);

        if ($kategori === '__null__') {
            $query->whereNull('kategori_keluar');
        } else {
            $query->where('kategori_keluar', $kategori);
        }

        if ($this->searchDetail) {
            $search = strtolower($this->searchDetail);
            $query->whereHas('produk', fn ($q) => $q
                ->whereRaw('LOWER(nama_produk) LIKE ?', ["%{$search}%"])
                ->orWhereRaw('LOWER(kode_produk) LIKE ?', ["%{$search}%"])
            );
        }

        return $query->orderBy('id')->get();
    }

    public function getSelectedGroupLabelProperty(): ?string
    {
        if (!$this->selectedGroupKey) return null;

        [$tanggal, $kategori] = $this->parseGroupKey($this->selectedGroupKey);
        $tglLabel   = Carbon::parse($tanggal)->format('d M Y');
        $katLabel   = $kategori === '__null__' ? 'Tanpa Kategori' : ($kategori ?? 'Tanpa Kategori');

        return "{$katLabel} — {$tglLabel}";
    }

    // ─── Actions ──────────────────────────────────────────────────────────────

    public function selectGroup(string $groupKey): void
    {
        $this->selectedGroupKey = ($this->selectedGroupKey === $groupKey) ? null : $groupKey;
        $this->searchDetail = '';

        if ($this->selectedGroupKey) {
            $this->dispatch('scroll-to-detail-keluar');
        }
    }

    public function clearSelectedGroup(): void
    {
        $this->selectedGroupKey = null;
        $this->searchDetail = '';
    }

    public function resetFilter(): void
    {
        $this->filterDari     = null;
        $this->filterSampai   = null;
        $this->filterKategori = '';
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function getJumlahDisplay(StokKeluar $item): string
    {
        $produk = $item->produk;
        $jumlah = (int) $item->jumlah;

        if (!$produk) {
            return number_format($jumlah, 0, ',', '.') . ' unit';
        }

        if ($produk->has_harga_eceran && $produk->hargaEceranAktif) {
            return $this->formatJumlahProduk($produk, $jumlah);
        }

        $satuanNama = $item->stokMasuk?->satuan?->nama_satuan ?? $produk->satuanProduk?->nama_satuan ?? 'unit';
        return number_format($jumlah, 0, ',', '.') . ' ' . $satuanNama;
    }

    /**
     * Format jumlah (satuan terkecil) untuk satu produk menjadi format konversi
     * pack+pcs jika produk punya multi-satuan jual, atau "jumlah satuan" biasa.
     */
    public function formatJumlahProduk(?Produk $produk, int $jumlah): string
    {
        if (!$produk) {
            return number_format($jumlah, 0, ',', '.') . ' unit';
        }

        if ($produk->has_harga_eceran && $produk->hargaEceranAktif) {
            $he = $produk->hargaEceranAktif;
            $jumlahPerPaket = (int) $he->jumlah_per_paket;

            if ($jumlahPerPaket > 0) {
                $converted = $produk->konversiDariSatuanTerkecil($jumlah, $he->satuan_paket_id);
                return $converted['display'] ?? (number_format($jumlah, 0, ',', '.') . ' ' . ($he->satuanEceran?->nama_satuan ?? 'pcs'));
            }

            return number_format($jumlah, 0, ',', '.') . ' ' . ($he->satuanEceran?->nama_satuan ?? 'pcs');
        }

        $satuanNama = $produk->satuanProduk?->nama_satuan ?? 'unit';
        return number_format($jumlah, 0, ',', '.') . ' ' . $satuanNama;
    }

    /**
     * Rincian Total Qty per produk untuk sekumpulan item StokKeluar (bisa lintas produk
     * dengan satuan konversi berbeda-beda), mis. "Yakult Light Biru: 1 Bungkus + 2 Pcs · Panci bakso: 3 Set".
     */
    public function formatQtyBreakdown(iterable $items): string
    {
        return collect($items)
            ->groupBy('produk_id')
            ->map(function ($group) {
                $produk = $group->first()->produk;
                $totalJumlah = (int) $group->sum('jumlah');
                $label = $produk?->nama_produk ?? ('Produk #' . $group->first()->produk_id);

                return $label . ': ' . $this->formatJumlahProduk($produk, $totalJumlah);
            })
            ->implode(' · ');
    }

    /** Rincian Total Qty untuk satu baris grup (tanggal_keluar + kategori_keluar) di tabel grup. */
    public function getGroupQtyBreakdown($group): string
    {
        $query = StokKeluar::query()
            ->whereDate('tanggal_keluar', $group->tanggal_keluar)
            ->with(['produk.satuanProduk', 'produk.hargaEceranAktif.satuanEceran', 'produk.hargaEceranAktif.satuanPaket']);

        if ($group->kategori_keluar === null) {
            $query->whereNull('kategori_keluar');
        } else {
            $query->where('kategori_keluar', $group->kategori_keluar);
        }

        return $this->formatQtyBreakdown($query->get());
    }

    /** Build composite group key */
    public static function makeGroupKey(string $tanggal, ?string $kategori): string
    {
        return $tanggal . '|' . ($kategori ?? '__null__');
    }

    /** Parse composite group key */
    protected function parseGroupKey(string $key): array
    {
        $parts = explode('|', $key, 2);
        return [$parts[0], $parts[1] ?? '__null__'];
    }
}
