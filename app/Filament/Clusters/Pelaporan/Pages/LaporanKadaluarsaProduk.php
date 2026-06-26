<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Exports\RekapKadaluarsaProdukExport;
use App\Filament\Clusters\Pelaporan;
use App\Filament\Resources\StokKeluarResource;
use App\Models\Produk;
use App\Models\StokMasuk;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class LaporanKadaluarsaProduk extends Page implements HasForms
{
    use InteractsWithForms, HasPageShield, WithPagination;

    protected static ?string $navigationIcon  = 'heroicon-o-exclamation-triangle';
    protected static string $view             = 'filament.clusters.pelaporan.pages.laporan-kadaluarsa-produk';
    protected static ?string $cluster         = Pelaporan::class;
    protected static ?int $navigationSort     = 6;
    protected static ?string $navigationLabel = 'Kadaluarsa Produk';
    protected static ?string $title           = 'Kadaluarsa Produk';

    protected $paginationTheme = 'tailwind';

    /** semua, mendekati, sudah */
    public string $filter = 'semua';
    public string $search = '';
    public int $perPage = 20;

    public function mount(): void
    {
        $queryFilter = request()->query('filter');
        if (in_array($queryFilter, ['mendekati', 'sudah'], true)) {
            $this->filter = $queryFilter;
        }
    }

    /**
     * Badge navigasi gabungan: Filament hanya mendukung 1 badge + 1 warna per item,
     * jadi kedua angka digabung dalam satu teks dengan warna mengikuti prioritas
     * (danger jika ada yang sudah kadaluarsa, kalau tidak baru warning).
     */
    public static function getNavigationBadge(): ?string
    {
        $sudah     = StokMasuk::sudahKadaluarsa()->count();
        $mendekati = StokMasuk::mendekatiKadaluarsa()->count();

        if ($sudah === 0 && $mendekati === 0) {
            return null;
        }

        $parts = [];
        if ($sudah > 0) $parts[] = (string) $sudah;
        if ($mendekati > 0) $parts[] = (string) $mendekati;

        return implode(' · ', $parts);
    }

    public static function getNavigationBadgeColor(): ?string
    {
        if (StokMasuk::sudahKadaluarsa()->count() > 0) {
            return 'danger';
        }
        if (StokMasuk::mendekatiKadaluarsa()->count() > 0) {
            return 'warning';
        }
        return null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        $sudah     = StokMasuk::sudahKadaluarsa()->count();
        $mendekati = StokMasuk::mendekatiKadaluarsa()->count();

        $parts = [];
        if ($sudah > 0) $parts[] = "{$sudah} sudah kadaluarsa";
        if ($mendekati > 0) $parts[] = "{$mendekati} mendekati kadaluarsa";

        return $parts ? implode(', ', $parts) : null;
    }

    public function updated($property): void
    {
        if (in_array($property, ['filter', 'search'])) {
            $this->resetPage();
        }
    }

    protected function baseQuery()
    {
        $query = StokMasuk::query()
            ->whereNotNull('tanggal_kadaluarsa')
            ->where('sisa_terkecil', '>', 0)
            ->with([
                'produk.supplier',
                'produk.satuanProduk',
                'produk.hargaEceranAktif.satuanEceran',
                'produk.hargaEceranAktif.satuanPaket',
                'notaPembelian',
                'satuan',
            ]);

        if ($this->filter === 'mendekati') {
            $query->mendekatiKadaluarsa();
        } elseif ($this->filter === 'sudah') {
            $query->sudahKadaluarsa();
        }

        if ($this->search) {
            $search = strtolower($this->search);
            $query->whereHas('produk', fn ($q) => $q
                ->whereRaw('LOWER(nama_produk) LIKE ?', ["%{$search}%"])
                ->orWhereRaw('LOWER(kode_produk) LIKE ?', ["%{$search}%"])
            );
        }

        return $query;
    }

    public function getItemsProperty()
    {
        return $this->baseQuery()
            ->orderBy('tanggal_kadaluarsa', 'asc')
            ->paginate($this->perPage);
    }

    public function getTotalMendekatiProperty(): int
    {
        return StokMasuk::mendekatiKadaluarsa()->count();
    }

    public function getTotalSudahProperty(): int
    {
        return StokMasuk::sudahKadaluarsa()->count();
    }

    /**
     * Format jumlah (satuan terkecil) menjadi format konversi pack+pcs jika produk
     * punya multi-satuan jual. Pola sama dengan ListStokKeluars::formatJumlahProduk().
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

    /** Label status hari kadaluarsa untuk satu baris StokMasuk. */
    public function statusHariLabel(StokMasuk $item): string
    {
        $hari = $item->sisa_hari_kadaluarsa;
        if ($hari === null) return '—';
        if ($hari < 0) return abs($hari) . ' hari lewat';
        if ($hari === 0) return 'Hari ini';
        return $hari . ' hari lagi';
    }

    public function tambahStokKeluarUrl(StokMasuk $item): string
    {
        return StokKeluarResource::getUrl('create', ['stok_masuk_id' => $item->id]);
    }

    public function exportExcel()
    {
        $items = $this->baseQuery()->orderBy('tanggal_kadaluarsa', 'asc')->get();

        $rows = $items->map(function (StokMasuk $item) {
            return [
                'produk'    => $item->produk?->nama_produk ?? '-',
                'kode'      => $item->produk?->kode_produk ?? '-',
                'supplier'  => $item->produk?->supplier?->name ?? '-',
                'no_nota'   => $item->notaPembelian?->no_nota ?? '-',
                'tanggal'   => $item->tanggal_kadaluarsa,
                'sisa_stok' => $this->formatJumlahProduk($item->produk, (int) $item->sisa_terkecil),
                'status'    => $this->statusHariLabel($item),
            ];
        });

        $filters = [
            'filter'  => $this->filter,
            'tanggal' => now()->format('d/m/Y H:i'),
        ];

        return Excel::download(
            new RekapKadaluarsaProdukExport($rows, $filters),
            'laporan-kadaluarsa-produk-' . now()->format('Y-m-d') . '.xlsx'
        );
    }
}
