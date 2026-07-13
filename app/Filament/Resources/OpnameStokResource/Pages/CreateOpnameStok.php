<?php

namespace App\Filament\Resources\OpnameStokResource\Pages;

use App\Filament\Resources\OpnameStokResource;
use App\Models\OpnameStok;
use App\Models\Produk;
use App\Models\StokPenyesuaian;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;

class CreateOpnameStok extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = OpnameStokResource::class;
    protected static string $view     = 'filament.resources.opname-stok.pages.create-opname-stok';
    protected static ?string $title   = 'Buat Penyesuaian Stok / Opname';

    // ─── State ────────────────────────────────────────────────────────────────

    public ?array $headerData = [];
    public ?array $itemData   = [];
    public array  $keranjang  = [];

    // ─── Mount ────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        $this->headerForm->fill([
            'is_auto_generated' => true,
            'nomor_opname'      => null,
            'tanggal_opname'    => now()->format('Y-m-d'),
            'deskripsi'         => '',
        ]);

        $this->resetItemForm();
    }

    // ─── Forms ────────────────────────────────────────────────────────────────

    protected function getForms(): array
    {
        return ['headerForm', 'itemForm'];
    }

    public function headerForm(Form $form): Form
    {
        return $form
            ->schema([
                Toggle::make('is_auto_generated')
                    ->label('Generate Nomor Opname Otomatis')
                    ->default(true)
                    ->live()
                    ->afterStateUpdated(function (bool $state, Set $set) {
                        $set('nomor_opname', $state ? null : '');
                    })
                    ->columnSpanFull(),

                TextInput::make('nomor_opname')
                    ->label('Nomor Opname')
                    ->required(fn (Get $get) => !$get('is_auto_generated'))
                    ->maxLength(100)
                    ->readOnly(fn (Get $get): bool => (bool) $get('is_auto_generated'))
                    // Nomor hasil generate tidak ditampilkan sebagai preview — nomor final
                    // baru dipastikan aman dari race condition saat benar-benar disimpan
                    // (lihat OpnameStok::createWithNomorAman), sehingga preview di sini
                    // berisiko berbeda dari nomor yang akhirnya tersimpan.
                    ->placeholder(fn (Get $get) => $get('is_auto_generated')
                        ? '🤖 Nomor dibuat otomatis oleh sistem.'
                        : null)
                    ->helperText(fn (Get $get) => $get('is_auto_generated')
                        ? null
                        : '✏️ Input nomor opname jika ingin diisi manual.')
                    ->dehydrated(fn (Get $get) => !$get('is_auto_generated')),

                DatePicker::make('tanggal_opname')
                    ->label('Tanggal Opname')
                    ->required()
                    ->default(now()->format('Y-m-d'))
                    ->native(false)
                    ->maxDate(now()),

                Textarea::make('deskripsi')
                    ->label('Deskripsi')
                    ->rows(2)
                    ->placeholder('Contoh: Opname rutin bulanan gudang utama')
                    ->columnSpanFull(),
            ])
            ->columns(2)
            ->statePath('headerData');
    }

    public function itemForm(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('produk_id')
                    ->label('Produk')
                    ->required()
                    ->searchable()
                    ->extraAttributes(['id' => 'produk-select-container'])
                    ->options(fn (): array => $this->queryProdukOptions())
                    ->getSearchResultsUsing(fn (string $search): array => $this->queryProdukOptions($search))
                    ->getOptionLabelUsing(fn ($value) => optional(
                        Produk::find($value),
                        fn ($p) => implode(' - ', array_filter([$p->kode_produk, $p->nama_produk]))
                    ))
                    ->live()
                    ->afterStateUpdated(function ($state, Set $set) {
                        $produk = $state ? Produk::find($state) : null;
                        $set('stok_sistem', $produk?->stok ?? 0);
                        $set('jumlah_paket_fisik', null);
                        $set('jumlah_eceran_fisik', null);
                        $set('stok_fisik', null);
                        $set('selisih', null);
                        $set('keterangan', '');
                    }),

                TextInput::make('stok_sistem')
                    ->label('Stok Sistem')
                    ->numeric()
                    ->required()
                    ->disabled()
                    ->dehydrated()
                    ->helperText(fn (Get $get) => 'Stok yang tercatat di sistem' . $this->formatKonversiHelper($get('produk_id'), $get('stok_sistem'))),

                // ── Input ganda (pack + eceran) untuk produk multi-satuan ──
                Grid::make(2)
                    ->visible(fn (Get $get) => $this->produkPunyaKonversi($get('produk_id')))
                    ->schema([
                        TextInput::make('jumlah_paket_fisik')
                            ->label(fn (Get $get) => 'Jumlah ' . ($this->satuanPaketLabel($get('produk_id')) ?? 'Paket'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->live(onBlur: true)
                            ->dehydrated(false)
                            ->afterStateUpdated(fn (Get $get, Set $set) => $this->recomputeStokFisik($get, $set)),

                        TextInput::make('jumlah_eceran_fisik')
                            ->label(fn (Get $get) => 'Jumlah ' . ($this->satuanEceranLabel($get('produk_id')) ?? 'Eceran'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->live(onBlur: true)
                            ->dehydrated(false)
                            ->afterStateUpdated(fn (Get $get, Set $set) => $this->recomputeStokFisik($get, $set)),
                    ]),

                // ── Input tunggal untuk produk satuan biasa ──
                TextInput::make('stok_fisik')
                    ->label('Stok Fisik (Hasil Opname)')
                    ->numeric()
                    ->required(fn (Get $get) => !$this->produkPunyaKonversi($get('produk_id')))
                    ->visible(fn (Get $get) => !$this->produkPunyaKonversi($get('produk_id')))
                    ->dehydrated()
                    ->dehydratedWhenHidden()
                    ->live()
                    ->debounce(250)
                    ->afterStateUpdated(fn (Get $get, Set $set) => $this->recomputeStokFisik($get, $set))
                    ->helperText('Jumlah stok hasil penghitungan fisik'),

                Placeholder::make('stok_fisik_terkecil_display')
                    ->label('Total Stok Fisik (satuan terkecil)')
                    ->visible(fn (Get $get) => $this->produkPunyaKonversi($get('produk_id')))
                    ->content(fn (Get $get) => $this->formatKonversi($get('produk_id'), (int) ($get('stok_fisik') ?? 0))),

                TextInput::make('selisih')
                    ->label('Selisih')
                    ->numeric()
                    ->disabled()
                    ->dehydrated()
                    ->prefix(fn ($state) => $state > 0 ? '+' : '')
                    ->helperText(fn (Get $get) =>
                        ($get('selisih') > 0
                            ? '✅ Kelebihan stok (akan ditambahkan)'
                            : ($get('selisih') < 0
                                ? '⚠️ Kekurangan stok (akan dikurangi)'
                                : 'Tidak ada selisih')
                        ) . $this->formatKonversiHelper($get('produk_id'), abs((int) ($get('selisih') ?? 0)))
                    ),

                Textarea::make('keterangan')
                    ->label('Keterangan (opsional)')
                    ->rows(2)
                    ->placeholder('Contoh: ditemukan barang rusak, dll.')
                    ->columnSpanFull(),
            ])
            ->columns(2)
            ->statePath('itemData');
    }

    // ─── Header Actions ───────────────────────────────────────────────────────

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Daftar')
                ->url(OpnameStokResource::getUrl('index'))
                ->color('gray')
                ->icon('heroicon-o-arrow-left'),
        ];
    }

    // ─── Keranjang Methods ────────────────────────────────────────────────────

    public function addToKeranjang(): void
    {
        $data = $this->itemForm->getState();

        $produkId = $data['produk_id'] ?? null;
        if (!$produkId) {
            Notification::make()->title('Pilih produk terlebih dahulu')->warning()->send();
            return;
        }
        if ($data['stok_fisik'] === null) {
            Notification::make()->title('Isi stok fisik hasil opname terlebih dahulu')->warning()->send();
            return;
        }

        $produk = Produk::find($produkId);

        $row = [
            'produk_id'    => $produkId,
            'produk_label' => ($produk->kode_produk ? $produk->kode_produk . ' - ' : '') . $produk->nama_produk,
            'stok_sistem'  => (int) $data['stok_sistem'],
            'stok_fisik'   => (int) $data['stok_fisik'],
            'selisih'      => (int) $data['selisih'],
            'keterangan'   => $data['keterangan'] ?? '',
        ];

        $existingIdx = null;
        foreach ($this->keranjang as $i => $item) {
            if ($item['produk_id'] === $produkId) {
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

        $this->resetItemForm();
        $this->dispatch('focus-produk-select');
    }

    public function removeKeranjangItem(int $index): void
    {
        if (isset($this->keranjang[$index])) {
            $nama = $this->keranjang[$index]['produk_label'];
            array_splice($this->keranjang, $index, 1);
            Notification::make()->title("'{$nama}' dihapus dari keranjang")->info()->send();
        }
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

        $headerState = $this->headerForm->getState();
        $isAutoGenerated = (bool) ($headerState['is_auto_generated'] ?? true);

        try {
            OpnameStok::createWithNomorAman(function () use ($headerState, $isAutoGenerated) {
                // Nomor opname di-generate ulang di sini (bukan pakai nilai dari
                // saat form dibuka) agar lockForUpdate() benar-benar mengunci
                // baris terakhir yang relevan di dalam transaksi ini.
                $nomorOpname = $isAutoGenerated ? OpnameStok::generateNomorOpname() : $headerState['nomor_opname'];

                $opname = OpnameStok::create([
                    'nomor_opname'      => $nomorOpname,
                    'is_auto_generated' => $isAutoGenerated,
                    'deskripsi'         => $headerState['deskripsi'] ?? null,
                    'tanggal_opname'    => $headerState['tanggal_opname'],
                    'user_id'           => auth()->id(),
                ]);

                foreach ($this->keranjang as $item) {
                    StokPenyesuaian::create([
                        'opname_stok_id'       => $opname->id,
                        'produk_id'            => $item['produk_id'],
                        'stok_fisik'           => $item['stok_fisik'],
                        'keterangan'           => $item['keterangan'] ?: null,
                        'tanggal_penyesuaian'  => $opname->tanggal_opname,
                        'user_id'              => auth()->id(),
                    ]);
                }
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            if (!str_contains($e->getMessage(), 'opname_stoks_nomor_opname_unique')) {
                throw $e;
            }

            Notification::make()
                ->title('Nomor Opname Sudah Dipakai')
                ->body($isAutoGenerated
                    ? 'Terjadi bentrok nomor opname karena penyimpanan bersamaan dari device lain. Silakan klik "Simpan Semua" sekali lagi.'
                    : 'Nomor opname yang Anda masukkan sudah dipakai oleh opname lain. Silakan gunakan nomor lain atau aktifkan "Generate Nomor Opname Otomatis".')
                ->danger()
                ->persistent()
                ->send();
            return;
        }

        Notification::make()
            ->title('Opname Stok Berhasil Disimpan')
            ->body(count($this->keranjang) . ' produk berhasil diproses.')
            ->success()->send();

        $this->redirect(OpnameStokResource::getUrl('index'));
    }

    // ─── Computed ─────────────────────────────────────────────────────────────

    public function getTotalProdukKeranjangProperty(): int
    {
        return count($this->keranjang);
    }

    // ─── Helpers: Konversi Satuan Pack+Pcs ───────────────────────────────────

    protected function queryProdukOptions(?string $search = null): array
    {
        return Produk::query()
            ->where('is_active', true)
            ->when($search, function ($q) use ($search) {
                $search = strtolower($search);
                $q->where(function ($q) use ($search) {
                    $q->whereRaw('LOWER(nama_produk) LIKE ?', ["%{$search}%"])
                        ->orWhereRaw('LOWER(kode_produk) LIKE ?', ["%{$search}%"])
                        ->orWhereRaw('LOWER(barcode) LIKE ?', ["%{$search}%"]);
                });
            })
            ->orderBy('nama_produk')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn ($p) => [
                $p->id => implode(' - ', array_filter([$p->kode_produk, $p->nama_produk])),
            ])
            ->toArray();
    }

    protected function produkPunyaKonversi(?int $produkId): bool
    {
        $produk = $produkId ? Produk::find($produkId) : null;
        return (bool) $produk?->hasKonversiAktif();
    }

    protected function satuanPaketLabel(?int $produkId): ?string
    {
        return $produkId ? Produk::find($produkId)?->satuanPaketLabel() : null;
    }

    protected function satuanEceranLabel(?int $produkId): ?string
    {
        return $produkId ? Produk::find($produkId)?->satuanEceranLabel() : null;
    }

    protected function formatKonversi(?int $produkId, int $jumlah): string
    {
        $produk = $produkId ? Produk::find($produkId) : null;
        return $produk ? $produk->formatJumlahTerkecil($jumlah) : number_format($jumlah, 0, ',', '.') . ' unit';
    }

    protected function formatKonversiHelper(?int $produkId, ?int $jumlah): string
    {
        if (!$this->produkPunyaKonversi($produkId) || $jumlah === null) {
            return '';
        }
        return ' (= ' . $this->formatKonversi($produkId, $jumlah) . ')';
    }

    protected function recomputeStokFisik(Get $get, Set $set): void
    {
        $produkId = $get('produk_id');
        $produk = $produkId ? Produk::find($produkId) : null;

        if ($produk && $produk->hasKonversiAktif()) {
            $paket = (int) ($get('jumlah_paket_fisik') ?? 0);
            $eceran = (int) ($get('jumlah_eceran_fisik') ?? 0);
            $totalFisik = $produk->gabungJumlahTerkecil($paket, $eceran);
            $set('stok_fisik', $totalFisik);
        } else {
            $totalFisik = (int) ($get('stok_fisik') ?? 0);
        }

        $stokSistem = (int) ($get('stok_sistem') ?? 0);
        $set('selisih', $totalFisik - $stokSistem);
    }

    private function resetItemForm(): void
    {
        $this->itemForm->fill([
            'produk_id'           => null,
            'stok_sistem'         => null,
            'jumlah_paket_fisik'  => null,
            'jumlah_eceran_fisik' => null,
            'stok_fisik'          => null,
            'selisih'             => null,
            'keterangan'          => '',
        ]);
    }
}
