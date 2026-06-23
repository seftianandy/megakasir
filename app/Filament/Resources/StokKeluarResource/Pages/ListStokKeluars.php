<?php

namespace App\Filament\Resources\StokKeluarResource\Pages;

use App\Filament\Resources\StokKeluarResource;
use App\Filament\Resources\StokKeluarResource\Widgets\StokKeluarStatsWidget;
use App\Models\StokKeluar;
use App\Models\StokMasuk;
use App\Models\Produk;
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
            ->with(['produk.satuanProduk', 'produk.kategoriProduk', 'stokMasuk']);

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
