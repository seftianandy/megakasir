<?php

namespace App\Filament\Resources\StokMasukResource\Pages;

use App\Filament\Resources\StokMasukResource;
use App\Models\NotaPembelian;
use App\Models\StokMasuk;
use App\Models\Supplier;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Livewire\WithPagination;

class ListStokMasuks extends Page implements HasForms
{
    use InteractsWithForms, WithPagination;

    protected static string $resource = StokMasukResource::class;
    protected static string $view     = 'filament.resources.stok-masuk.pages.list-stok-masuks';
    protected static ?string $title   = 'Mutasi Stok Masuk';

    // ─── State ────────────────────────────────────────────────────────────────

    /** ID nota yang sedang dipilih untuk ditampilkan detailnya */
    public ?int $selectedNotaId = null;

    /** Mode tampil stok tanpa nota */
    public bool $showTanpaNota = false;

    /** Filter tanggal untuk tabel nota */
    public ?string $filterDari    = null;
    public ?string $filterSampai  = null;
    public ?string $filterStatus  = '';
    public ?string $filterSupplier = '';

    /** Jumlah item per halaman untuk tabel nota */
    public int $notaPerPage = 15;

    /** Search tabel detail */
    public string $searchDetail = '';

    // ─── Mount ────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        // Tidak ada init khusus
    }

    // ─── Header Actions ───────────────────────────────────────────────────────

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('download_rekap')
                ->label('Download Rekap')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->modalHeading('Download Rekap Stok Masuk')
                ->modalSubmitActionLabel('Download Excel')
                ->form([
                    \Filament\Forms\Components\Select::make('supplier_id')
                        ->label('Supplier')
                        ->placeholder('Semua Supplier')
                        ->options(fn () => Supplier::pluck('name', 'id'))
                        ->searchable()
                        ->preload(),
                    \Filament\Forms\Components\Grid::make(2)->schema([
                        \Filament\Forms\Components\DatePicker::make('dari_tanggal')
                            ->label('Dari Tanggal')
                            ->native(false)
                            ->prefixIcon('heroicon-o-calendar-days'),
                        \Filament\Forms\Components\DatePicker::make('sampai_tanggal')
                            ->label('Sampai Tanggal')
                            ->native(false)
                            ->prefixIcon('heroicon-o-calendar-days'),
                    ]),
                ])
                ->action(function (array $data) {
                    $supplierId    = $data['supplier_id'] ?? null;
                    $dariTanggal   = $data['dari_tanggal'] ?? null;
                    $sampaiTanggal = $data['sampai_tanggal'] ?? null;

                    $query = StokMasuk::query()
                        ->with(['produk.supplier', 'produk.satuanProduk', 'notaPembelian.supplier', 'satuan', 'user']);

                    if ($supplierId) {
                        $query->where(function ($q) use ($supplierId) {
                            $q->whereHas('notaPembelian', fn ($s) => $s->where('supplier_id', $supplierId))
                              ->orWhereHas('produk', fn ($s) => $s->where('supplier_id', $supplierId));
                        });
                    }
                    if ($dariTanggal && $sampaiTanggal) {
                        $query->whereBetween('tanggal_masuk', [$dariTanggal, $sampaiTanggal]);
                    } elseif ($dariTanggal) {
                        $query->where('tanggal_masuk', '>=', $dariTanggal);
                    } elseif ($sampaiTanggal) {
                        $query->where('tanggal_masuk', '<=', $sampaiTanggal);
                    }

                    $stokMasuks   = $query->orderBy('tanggal_masuk', 'desc')->get();
                    $supplierName = $supplierId ? Supplier::find($supplierId)?->name : null;
                    $filters = [
                        'dari_tanggal'   => $dariTanggal   ? Carbon::parse($dariTanggal)->format('d/m/Y')   : null,
                        'sampai_tanggal' => $sampaiTanggal ? Carbon::parse($sampaiTanggal)->format('d/m/Y') : null,
                        'supplier_name'  => $supplierName,
                    ];

                    return \Maatwebsite\Excel\Facades\Excel::download(
                        new \App\Exports\RekapStokMasukExport($stokMasuks, $filters),
                        'rekap-stok-masuk-' . now()->format('Y-m-d') . '.xlsx'
                    );
                }),

            Actions\Action::make('create')
                ->label('Tambah Stok Masuk')
                ->icon('heroicon-o-plus')
                ->url(StokMasukResource::getUrl('create')),
        ];
    }

    // ─── Widgets ──────────────────────────────────────────────────────────────

    public function getHeaderWidgets(): array
    {
        return [
            StokMasukResource\Widgets\StokMasukStatsWidget::class,
        ];
    }

    // ─── Data: Tabel Nota Pembelian ───────────────────────────────────────────

    public function getNotasProperty()
    {
        $query = NotaPembelian::query()
            ->withCount('stokMasuks')
            ->with(['supplier', 'user', 'stokMasuks.produk.supplier'])
            ->withSum('stokMasuks as total_nilai_item', \Illuminate\Support\Facades\DB::raw('jumlah * harga_beli'));

        if ($this->filterDari) {
            $query->whereDate('tanggal_nota', '>=', $this->filterDari);
        }
        if ($this->filterSampai) {
            $query->whereDate('tanggal_nota', '<=', $this->filterSampai);
        }
        if ($this->filterStatus !== '' && $this->filterStatus !== null) {
            $query->where('status', $this->filterStatus);
        }
        if ($this->filterSupplier !== '' && $this->filterSupplier !== null) {
            $query->where('supplier_id', $this->filterSupplier);
        }

        return $query->orderByDesc('tanggal_nota')->orderByDesc('id')->paginate($this->notaPerPage, ['*'], 'nota_page');
    }

    public function getSuppliersProperty()
    {
        return Supplier::orderBy('name')->pluck('name', 'id');
    }

    public function getJumlahTanpaNotaProperty(): int
    {
        return StokMasuk::whereNull('nota_pembelian_id')->withoutGlobalScopes()->count();
    }

    // ─── Data: Tabel Detail Stok Masuk ────────────────────────────────────────

    public function getDetailItemsProperty()
    {
        if (!$this->selectedNotaId) return collect();

        $query = StokMasuk::query()
            ->where('nota_pembelian_id', $this->selectedNotaId)
            ->with([
                'produk.satuanProduk',
                'produk.kategoriProduk',
                'produk.supplier',
                'produk.hargaEceran' => fn ($q) => $q->where('is_active', true),
                'satuan',
                'user',
                'notaPembelian',
            ])
            ->withoutGlobalScopes();

        if ($this->searchDetail) {
            $search = strtolower($this->searchDetail);
            $query->whereHas('produk', fn ($q) => $q
                ->whereRaw('LOWER(nama_produk) LIKE ?', ["%{$search}%"])
                ->orWhereRaw('LOWER(kode_produk) LIKE ?', ["%{$search}%"])
            );
        }

        return $query->orderBy('id')->get();
    }

    public function getSelectedNotaProperty(): ?NotaPembelian
    {
        if (!$this->selectedNotaId) return null;
        return NotaPembelian::with(['supplier', 'logs.user', 'stokMasuks.produk.supplier'])->find($this->selectedNotaId);
    }

    // ─── Actions ──────────────────────────────────────────────────────────────

    public function selectNota(int $notaId): void
    {
        $this->selectedNotaId = ($this->selectedNotaId === $notaId) ? null : $notaId;
        $this->showTanpaNota  = false;
        $this->searchDetail   = '';

        // Dispatch ke widget agar query ikut terupdate
        $this->dispatch('stokDetailNotaChanged',
            notaId: $this->selectedNotaId,
            tanpaNota: false
        );

        if ($this->selectedNotaId) {
            $this->dispatch('scroll-to-detail');
        }
    }

    public function clearSelectedNota(): void
    {
        $this->selectedNotaId = null;
        $this->showTanpaNota  = false;
        $this->searchDetail   = '';

        $this->dispatch('stokDetailNotaChanged', notaId: null, tanpaNota: false);
    }

    public function toggleTanpaNota(): void
    {
        $this->showTanpaNota  = !$this->showTanpaNota;
        $this->selectedNotaId = null;
        $this->searchDetail   = '';

        $this->dispatch('stokDetailNotaChanged',
            notaId: null,
            tanpaNota: $this->showTanpaNota
        );

        if ($this->showTanpaNota) {
            $this->dispatch('scroll-to-detail');
        }
    }

    public function resetFilter(): void
    {
        $this->filterDari     = null;
        $this->filterSampai   = null;
        $this->filterStatus   = '';
        $this->filterSupplier = '';
    }

    public function mulaiProses(int $notaId): void
    {
        $nota = NotaPembelian::find($notaId);
        if (!$nota) return;
        try {
            $nota->mulaiProses();
            Notification::make()->title('Status diperbarui ke Proses 🚚')->success()->send();
        } catch (\Exception $e) {
            Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
        }
    }

    // ─── Helpers (dipakai di blade) ───────────────────────────────────────────

    public function buildProgressBar(NotaPembelian $nota): string
    {
        $primary  = '#018390';
        $inactive = '#d1d5db';
        $steps    = [
            [
                'label' => 'Order Dibuat',
                'icon'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
                'done'  => in_array($nota->status, ['order', 'proses', 'selesai']),
                'ts'    => $nota->tanggal_order,
            ],
            [
                'label' => 'Pesanan Dikirim',
                'icon'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0H3m14 0h2"/></svg>',
                'done'  => in_array($nota->status, ['proses', 'selesai']),
                'ts'    => $nota->tanggal_proses,
            ],
            [
                'label' => 'Order Selesai',
                'icon'  => '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                'done'  => $nota->status === 'selesai',
                'ts'    => $nota->tanggal_selesai,
            ],
        ];

        $html = '<div style="display:flex;align-items:flex-start;gap:0;width:100%;min-width:220px;">';

        foreach ($steps as $i => $step) {
            $color     = $step['done'] ? $primary : $inactive;
            $bgCircle  = $step['done'] ? $primary : '#fff';
            $iconColor = $step['done'] ? '#fff' : $inactive;
            $tsText    = $step['ts'] ? Carbon::parse($step['ts'])->format('d M Y H:i') : '—';

            $html .= '<div style="display:flex;flex-direction:column;align-items:center;flex:1;position:relative;">';

            // Garis kiri
            if ($i > 0) {
                $lineColor = $steps[$i - 1]['done'] && $step['done'] ? $primary : $inactive;
                $html .= '<div style="position:absolute;top:17px;left:0;width:50%;height:2px;background:' . $lineColor . ';z-index:0;"></div>';
            }
            // Garis kanan
            if ($i < count($steps) - 1) {
                $lineColor = $step['done'] ? $primary : $inactive;
                $html .= '<div style="position:absolute;top:17px;right:0;width:50%;height:2px;background:' . $lineColor . ';z-index:0;"></div>';
            }

            // Lingkaran icon
            $html .= '<div style="
                width:36px;height:36px;border-radius:50%;
                background:' . $bgCircle . ';
                border:2px solid ' . $color . ';
                display:flex;align-items:center;justify-content:center;
                z-index:1;position:relative;
                color:' . $iconColor . ';
                box-shadow: 0 1px 4px rgba(0,0,0,0.07);
            ">' . $step['icon'] . '</div>';

            // Label + timestamp
            $html .= '<div style="text-align:center;margin-top:6px;">';
            $html .= '<div style="font-size:10px;font-weight:700;color:' . ($step['done'] ? '#111827' : '#9ca3af') . ';white-space:nowrap;">' . $step['label'] . '</div>';
            $html .= '<div style="font-size:9px;color:#9ca3af;margin-top:1px;white-space:nowrap;">' . $tsText . '</div>';
            $html .= '</div>';

            $html .= '</div>';
        }

        $html .= '</div>';
        return $html;
    }
}
