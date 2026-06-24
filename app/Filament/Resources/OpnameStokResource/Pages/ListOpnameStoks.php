<?php

namespace App\Filament\Resources\OpnameStokResource\Pages;

use App\Filament\Resources\OpnameStokResource;
use App\Models\OpnameStok;
use App\Models\StokPenyesuaian;
use App\Exports\StokPenyesuaianExport;
use Filament\Actions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class ListOpnameStoks extends Page implements HasForms
{
    use InteractsWithForms, WithPagination;

    protected static string $resource = OpnameStokResource::class;
    protected static string $view     = 'filament.resources.opname-stok.pages.list-opname-stoks';
    protected static ?string $title   = 'Penyesuaian Stok / Opname';

    // ─── State ────────────────────────────────────────────────────────────────

    public ?int $selectedOpnameId = null;

    public ?string $filterDari   = null;
    public ?string $filterSampai = null;

    public int $opnamePerPage = 15;

    // ─── Header Actions ───────────────────────────────────────────────────────

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export')
                ->label('Download Rekap')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => $this->exportExcel()),

            Actions\Action::make('create')
                ->label('Buat Opname')
                ->icon('heroicon-o-plus')
                ->url(OpnameStokResource::getUrl('create')),
        ];
    }

    // ─── Data: Tabel Opname ───────────────────────────────────────────────────

    public function getOpnamesProperty()
    {
        $query = OpnameStok::query()
            ->withCount('stokPenyesuaians as jumlah_produk')
            ->withCount(['stokPenyesuaians as jumlah_kelebihan' => fn ($q) => $q->where('selisih', '>', 0)])
            ->withCount(['stokPenyesuaians as jumlah_kekurangan' => fn ($q) => $q->where('selisih', '<', 0)])
            ->with('user');

        if ($this->filterDari) {
            $query->whereDate('tanggal_opname', '>=', $this->filterDari);
        }
        if ($this->filterSampai) {
            $query->whereDate('tanggal_opname', '<=', $this->filterSampai);
        }

        return $query->orderByDesc('tanggal_opname')
            ->orderByDesc('id')
            ->paginate($this->opnamePerPage, ['*'], 'opname_page');
    }

    // ─── Data: Tabel Detail ───────────────────────────────────────────────────

    public function getDetailItemsProperty()
    {
        if (!$this->selectedOpnameId) return collect();

        return StokPenyesuaian::query()
            ->where('opname_stok_id', $this->selectedOpnameId)
            ->with(['produk.satuanProduk', 'produk.hargaEceranAktif.satuanEceran', 'produk.hargaEceranAktif.satuanPaket'])
            ->orderBy('id')
            ->get();
    }

    public function getSelectedOpnameProperty(): ?OpnameStok
    {
        if (!$this->selectedOpnameId) return null;
        return OpnameStok::with('user')->find($this->selectedOpnameId);
    }

    // ─── Actions ──────────────────────────────────────────────────────────────

    public function selectOpname(int $opnameId): void
    {
        $this->selectedOpnameId = ($this->selectedOpnameId === $opnameId) ? null : $opnameId;

        if ($this->selectedOpnameId) {
            $this->dispatch('scroll-to-detail-opname');
        }
    }

    public function resetFilter(): void
    {
        $this->filterDari   = null;
        $this->filterSampai = null;
    }

    public function exportExcel()
    {
        $query = StokPenyesuaian::query()->with(['produk.kategoriProduk', 'user', 'opnameStok']);

        if ($this->filterDari) {
            $query->whereHas('opnameStok', fn ($q) => $q->whereDate('tanggal_opname', '>=', $this->filterDari));
        }
        if ($this->filterSampai) {
            $query->whereHas('opnameStok', fn ($q) => $q->whereDate('tanggal_opname', '<=', $this->filterSampai));
        }

        $penyesuaians = $query->orderBy('tanggal_penyesuaian', 'desc')->get();

        return Excel::download(
            new StokPenyesuaianExport($penyesuaians),
            'laporan-stok-opname-' . now()->format('Y-m-d') . '.xlsx'
        );
    }
}
