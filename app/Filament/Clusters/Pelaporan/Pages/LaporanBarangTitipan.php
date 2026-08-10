<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Filament\Clusters\Pelaporan;
use App\Models\Penitipan;
use App\Models\PenitipanItem;
use App\Models\Penjual;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;

class LaporanBarangTitipan extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static string $view = 'filament.clusters.pelaporan.pages.laporan-barang-titipan';

    protected static ?string $cluster = Pelaporan::class;

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Laporan Barang Titipan';

    // ── Filter ──────────────────────────────────────────────────────────────

    public ?string $tanggal_mulai = null;
    public ?string $tanggal_akhir = null;
    public ?int    $penjual_id    = null;
    public ?string $status        = null;

    public function mount(): void
    {
        $this->tanggal_mulai = now()->startOfMonth()->toDateString();
        $this->tanggal_akhir = now()->toDateString();
    }

    protected function getFormSchema(): array
    {
        return [
            Grid::make(12)->schema([
                DatePicker::make('tanggal_mulai')
                    ->label('Dari Tanggal')
                    ->native(false)
                    ->required()
                    ->reactive()
                    ->debounce(400)
                    ->maxDate(fn () => $this->tanggal_akhir ?: now())
                    ->columnSpan(3),

                DatePicker::make('tanggal_akhir')
                    ->label('Sampai Tanggal')
                    ->native(false)
                    ->required()
                    ->reactive()
                    ->debounce(400)
                    ->minDate(fn () => $this->tanggal_mulai)
                    ->maxDate(now())
                    ->columnSpan(3),

                Select::make('penjual_id')
                    ->label('Penjual')
                    ->options(Penjual::orderBy('nama')->pluck('nama', 'id'))
                    ->searchable()
                    ->placeholder('Semua penjual')
                    ->reactive()
                    ->columnSpan(3),

                Select::make('status')
                    ->label('Status')
                    ->options([
                        'draft'    => 'Draft',
                        'berjalan' => 'Berjalan',
                        'selesai'  => 'Selesai',
                    ])
                    ->placeholder('Semua status')
                    ->reactive()
                    ->columnSpan(3),
            ]),
        ];
    }

    // ── Query utama ─────────────────────────────────────────────────────────

    public function getPenitipansProperty()
    {
        $mulai = Carbon::parse($this->tanggal_mulai)->startOfDay();
        $akhir = Carbon::parse($this->tanggal_akhir)->endOfDay();

        return Penitipan::with(['penjual', 'items'])
            ->whereBetween('tanggal_titip', [$mulai, $akhir])
            ->when($this->penjual_id, fn ($q) => $q->where('penjual_id', $this->penjual_id))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->orderBy('tanggal_titip', 'desc')
            ->get();
    }

    // ── Ringkasan agregat ────────────────────────────────────────────────────

    public function getTotalPenitipanProperty(): int
    {
        return $this->penitipans->count();
    }

    public function getTotalItemTitipProperty(): int
    {
        return (int) $this->penitipans->sum(fn ($p) => $p->items->sum('jumlah_titip'));
    }

    public function getTotalItemTerjualProperty(): int
    {
        return (int) $this->penitipans->sum(fn ($p) => $p->items->sum('jumlah_terjual'));
    }

    public function getTotalItemSisaProperty(): int
    {
        return (int) $this->penitipans->sum(fn ($p) => $p->items->sum(fn ($i) => $i->sisa));
    }

    public function getTotalOmzetProperty(): float
    {
        return (float) $this->penitipans->sum(fn ($p) => $p->total_omzet);
    }

    public function getTotalKeuntunganTokoProperty(): float
    {
        return (float) $this->penitipans->sum(fn ($p) => $p->total_keuntungan_toko);
    }

    public function getTotalHakPenjualProperty(): float
    {
        return (float) $this->penitipans->sum(fn ($p) => $p->total_hak_penjual);
    }

    // ── Ringkasan per penjual ────────────────────────────────────────────────

    public function getRingkasanPerPenjualProperty()
    {
        return $this->penitipans
            ->groupBy('penjual_id')
            ->map(function ($penitipans) {
                $penjual = $penitipans->first()->penjual;

                return [
                    'penjual_id'        => $penjual?->id,
                    'nama_penjual'      => $penjual?->nama ?? '-',
                    'no_hp'             => $penjual?->no_hp ?? '-',
                    'jumlah_periode'    => $penitipans->count(),
                    'total_titip'       => (int) $penitipans->sum(fn ($p) => $p->items->sum('jumlah_titip')),
                    'total_terjual'     => (int) $penitipans->sum(fn ($p) => $p->items->sum('jumlah_terjual')),
                    'total_sisa'        => (int) $penitipans->sum(fn ($p) => $p->items->sum(fn ($i) => $i->sisa)),
                    'total_omzet'       => (float) $penitipans->sum(fn ($p) => $p->total_omzet),
                    'total_keuntungan'  => (float) $penitipans->sum(fn ($p) => $p->total_keuntungan_toko),
                    'total_hak_penjual' => (float) $penitipans->sum(fn ($p) => $p->total_hak_penjual),
                ];
            })
            ->sortByDesc('total_omzet')
            ->values();
    }

    // ── Detail per periode ───────────────────────────────────────────────────

    public function getDetailPerPeriodeProperty()
    {
        return $this->penitipans->map(function (Penitipan $p) {
            return [
                'kode'             => $p->kode,
                'penjual'          => $p->penjual?->nama ?? '-',
                'tanggal_titip'    => $p->tanggal_titip?->format('d/m/Y') ?? '-',
                'tanggal_selesai'  => $p->tanggal_selesai?->format('d/m/Y') ?? '-',
                'status'           => $p->status,
                'status_label'     => $p->status_label,
                'jenis_produk'     => $p->items->count(),
                'total_titip'      => $p->items->sum('jumlah_titip'),
                'total_terjual'    => $p->items->sum('jumlah_terjual'),
                'total_sisa'       => $p->items->sum(fn ($i) => $i->sisa),
                'omzet'            => $p->total_omzet,
                'keuntungan_toko'  => $p->total_keuntungan_toko,
                'hak_penjual'      => $p->total_hak_penjual,
            ];
        });
    }
}
