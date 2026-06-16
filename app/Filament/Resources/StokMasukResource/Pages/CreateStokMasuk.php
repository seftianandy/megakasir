<?php

namespace App\Filament\Resources\StokMasukResource\Pages;

use App\Filament\Resources\StokMasukResource;
use App\Models\DetailTransaksi;
use App\Models\NotaPembelian;
use App\Models\Produk;
use App\Models\StokMasuk;
use App\Models\Supplier;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class CreateStokMasuk extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = StokMasukResource::class;

    protected static string $view = 'filament.resources.stok-masuk.pages.create-stok-masuk';

    protected static ?string $title = 'Tambah Stok Masuk';

    // ─── State ────────────────────────────────────────────────────────────────

    public ?array $notaData = [];
    public ?array $itemData = [];
    public array  $keranjang = [];   // array of item objects
    public int    $editingIndex = -1; // -1 = tidak ada yang diedit

    // ─── Boot ─────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        $this->notaForm->fill([
            'is_auto_generated' => true,
            'no_nota'           => NotaPembelian::generateNoNota(),
            'supplier_id'       => null,
        ]);

        $this->itemForm->fill([
            'produk_id'     => null,
            'jumlah'        => null,
            'tanggal_masuk' => now()->format('Y-m-d'),
            'keterangan'    => '',
        ]);
    }

    // ─── Forms ────────────────────────────────────────────────────────────────

    protected function getForms(): array
    {
        return ['notaForm', 'itemForm'];
    }

    /**
     * Form bagian atas: info nota + pilihan supplier
     */
    public function notaForm(Form $form): Form
    {
        return $form
            ->schema([
                Toggle::make('is_auto_generated')
                    ->label('Generate Nomor Nota Otomatis')
                    ->helperText('Aktifkan untuk membiarkan sistem membuat nomor nota secara otomatis.')
                    ->default(true)
                    ->live()
                    ->afterStateUpdated(function (bool $state, Set $set) {
                        $set('no_nota', $state ? NotaPembelian::generateNoNota() : '');
                    })
                    ->columnSpanFull(),

                TextInput::make('no_nota')
                    ->label('Nomor Nota')
                    ->required()
                    ->maxLength(100)
                    ->readOnly(fn (Get $get): bool => (bool) $get('is_auto_generated'))
                    ->helperText(fn (Get $get) => $get('is_auto_generated')
                        ? 'Nomor dibuat otomatis oleh sistem.'
                        : 'Input nomor nota sesuai dokumen dari supplier.'),

                Select::make('supplier_id')
                    ->label('Filter Supplier (opsional)')
                    ->options(fn () => Supplier::orderBy('name')->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->placeholder('Semua Supplier')
                    ->helperText('Pilih supplier untuk memfilter daftar produk hanya dari supplier tersebut.')
                    ->live(),
            ])
            ->columns(2)
            ->statePath('notaData');
    }

    /**
     * Form input satu item (produk + jumlah + tanggal + keterangan)
     * di sebelah kiri; analisa di sebelah kanan
     */
    public function itemForm(Form $form): Form
    {
        return $form
            ->schema([
                \Filament\Forms\Components\Grid::make(2)->schema([

                    // ── Kiri: Input Item ──────────────────────────────────
                    \Filament\Forms\Components\Group::make()->schema([

                        Select::make('produk_id')
                            ->label('Produk')
                            ->required()
                            ->searchable()
                            ->extraAttributes(['id' => 'produk-select-container'])
                            ->getSearchResultsUsing(function (string $search): array {
                                $search     = strtolower($search);
                                $supplierId = $this->notaData['supplier_id'] ?? null;

                                return Produk::query()
                                    ->with('supplier')
                                    ->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))
                                    ->where('is_active', true)
                                    ->where(function ($q) use ($search) {
                                        $q->whereRaw('LOWER(nama_produk) LIKE ?', ["%{$search}%"])
                                            ->orWhereRaw('LOWER(kode_produk) LIKE ?', ["%{$search}%"])
                                            ->orWhereRaw('LOWER(barcode) LIKE ?', ["%{$search}%"]);
                                    })
                                    ->limit(50)
                                    ->get()
                                    ->mapWithKeys(fn ($p) => [
                                        $p->id => implode(' - ', array_filter([
                                            $p->supplier?->name,
                                            $p->kode_produk,
                                            $p->barcode,
                                            $p->nama_produk,
                                        ])),
                                    ])
                                    ->toArray();
                            })
                            ->getOptionLabelUsing(fn ($value) => optional(
                                Produk::with('supplier')->find($value),
                                fn ($p) => implode(' - ', array_filter([
                                    $p->supplier?->name,
                                    $p->kode_produk,
                                    $p->barcode,
                                    $p->nama_produk,
                                ]))
                            ))
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                $this->updateItemKeterangan($set, $get);
                            }),

                        \Filament\Forms\Components\Grid::make(2)
                            ->schema([

                                TextInput::make('jumlah')
                                    ->label('Jumlah')
                                    ->required()
                                    ->numeric()
                                    ->minValue(1)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $this->updateItemKeterangan($set, $get);
                                    }),

                                DatePicker::make('tanggal_masuk')
                                    ->label('Tanggal Masuk')
                                    ->required()
                                    ->default(now()->format('Y-m-d'))
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $this->updateItemKeterangan($set, $get);
                                    }),

                            ]),

                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->maxLength(255)
                            ->rows(2)
                            ->helperText('Tergenerate otomatis, bisa diubah.'),

                    ]),

                    // ── Kanan: Analisa Stok ───────────────────────────────
                    \Filament\Forms\Components\Group::make()->schema([

                        Placeholder::make('analisa_produk')
                            ->label('Analisa Stok & Penjualan')
                            ->live()
                            ->content(function (Get $get): HtmlString {
                                $produkId = $get('produk_id');

                                if (!$produkId) {
                                    return new HtmlString('
                                        <div style="border: 1.5px dashed #b3dde0; border-radius: 10px; padding: 28px 20px; text-align: center; background: #f0fafa;">
                                            <div style="font-size: 28px; margin-bottom: 8px;">📦</div>
                                            <div style="font-size: 13px; font-weight: 600; color: #017682; margin-bottom: 4px;">Pilih produk terlebih dahulu</div>
                                            <div style="font-size: 12px; color: #5fa8af;">Analisa stok dan saran order akan muncul di sini.</div>
                                        </div>
                                    ');
                                }

                                return \App\Filament\Resources\NotaPembelianResource::buildAnalisaHtml((int) $produkId);
                            }),

                        \Filament\Forms\Components\Actions::make([
                            \Filament\Forms\Components\Actions\Action::make('lihat_analisa_detail')
                                ->label('Lihat Detail Analisa')
                                ->icon('heroicon-o-chart-bar')
                                ->color('gray')
                                ->size('sm')
                                ->modalHeading(fn (Get $get) => 'Analisa Penjualan: ' . (Produk::find($get('produk_id'))?->nama_produk ?? '—'))
                                ->modalWidth('4xl')
                                ->modalSubmitAction(false)
                                ->modalCancelActionLabel('Tutup')
                                ->visible(fn (Get $get) => filled($get('produk_id')))
                                ->modalContent(fn (Get $get): HtmlString =>
                                    \App\Filament\Resources\NotaPembelianResource::buildAnalisaDetailHtml((int) $get('produk_id'))
                                ),
                        ]),

                    ]),

                ]),
            ])
            ->statePath('itemData');
    }

    // ─── Actions ──────────────────────────────────────────────────────────────

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Daftar')
                ->url(StokMasukResource::getUrl('index'))
                ->color('gray')
                ->icon('heroicon-o-arrow-left'),
        ];
    }

    // ─── Item Keranjang Methods ────────────────────────────────────────────────

    /**
     * Tambahkan item saat ini ke keranjang
     */
    public function addToKeranjang(): void
    {
        $data = $this->itemForm->getState();

        $produkId = $data['produk_id'] ?? null;
        if (!$produkId) {
            Notification::make()->title('Pilih produk terlebih dahulu')->warning()->send();
            return;
        }
        if (!$data['jumlah'] || (int) $data['jumlah'] < 1) {
            Notification::make()->title('Jumlah harus diisi dan minimal 1')->warning()->send();
            return;
        }

        $produk = Produk::with('supplier', 'satuanProduk')->find($produkId);

        if ($this->editingIndex >= 0) {
            // Update item yang sedang diedit
            $this->keranjang[$this->editingIndex] = [
                'produk_id'     => $produkId,
                'produk_label'  => $this->buildProdukLabel($produk),
                'nama_produk'   => $produk->nama_produk,
                'satuan'        => $produk->satuanProduk?->nama_satuan ?? 'unit',
                'jumlah'        => (int) $data['jumlah'],
                'harga_beli'    => $produk->harga_beli ?? 0,
                'tanggal_masuk' => $data['tanggal_masuk'],
                'keterangan'    => $data['keterangan'] ?? '',
            ];
            $this->editingIndex = -1;
            Notification::make()->title('Item diperbarui')->success()->send();
        } else {
            // Tambah item baru
            $this->keranjang[] = [
                'produk_id'     => $produkId,
                'produk_label'  => $this->buildProdukLabel($produk),
                'nama_produk'   => $produk->nama_produk,
                'satuan'        => $produk->satuanProduk?->nama_satuan ?? 'unit',
                'jumlah'        => (int) $data['jumlah'],
                'harga_beli'    => $produk->harga_beli ?? 0,
                'tanggal_masuk' => $data['tanggal_masuk'],
                'keterangan'    => $data['keterangan'] ?? '',
            ];
            Notification::make()->title('Produk ditambahkan ke keranjang')->success()->send();
        }

        // Reset form input item
        $this->itemForm->fill([
            'produk_id'     => null,
            'jumlah'        => null,
            'tanggal_masuk' => now()->format('Y-m-d'),
            'keterangan'    => '',
        ]);

        $this->dispatch('focus-produk-select');
    }

    /**
     * Muat item dari keranjang ke form untuk diedit
     */
    public function editKeranjangItem(int $index): void
    {
        if (!isset($this->keranjang[$index])) return;

        $item = $this->keranjang[$index];
        $this->editingIndex = $index;

        $this->itemForm->fill([
            'produk_id'     => $item['produk_id'],
            'jumlah'        => $item['jumlah'],
            'tanggal_masuk' => $item['tanggal_masuk'],
            'keterangan'    => $item['keterangan'],
        ]);
    }

    /**
     * Batalkan mode edit
     */
    public function cancelEdit(): void
    {
        $this->editingIndex = -1;
        $this->itemForm->fill([
            'produk_id'     => null,
            'jumlah'        => null,
            'tanggal_masuk' => now()->format('Y-m-d'),
            'keterangan'    => '',
        ]);
    }

    /**
     * Hapus item dari keranjang
     */
    public function removeKeranjangItem(int $index): void
    {
        if (isset($this->keranjang[$index])) {
            $nama = $this->keranjang[$index]['nama_produk'];
            array_splice($this->keranjang, $index, 1);

            if ($this->editingIndex === $index) {
                $this->editingIndex = -1;
            }

            Notification::make()->title("'{$nama}' dihapus dari keranjang")->info()->send();
        }
    }

    /**
     * Simpan semua item keranjang sebagai StokMasuk dengan nota yang sama
     */
    public function saveAll(): void
    {
        if (empty($this->keranjang)) {
            Notification::make()
                ->title('Keranjang kosong')
                ->body('Tambahkan minimal satu produk ke keranjang sebelum menyimpan.')
                ->warning()
                ->send();
            return;
        }

        $notaState = $this->notaForm->getState();

        DB::transaction(function () use ($notaState) {
            // Buat atau ambil nota
            $nota = NotaPembelian::create([
                'no_nota'          => $notaState['no_nota'],
                'is_auto_generated'=> (bool) ($notaState['is_auto_generated'] ?? true),
                'supplier_id'      => $notaState['supplier_id'] ?? null,
                'tanggal_nota'     => now()->format('Y-m-d'),
                'user_id'          => auth()->id(),
            ]);

            // Buat StokMasuk untuk setiap item — observer jalan otomatis
            foreach ($this->keranjang as $item) {
                StokMasuk::create([
                    'nota_pembelian_id' => $nota->id,
                    'produk_id'         => $item['produk_id'],
                    'jumlah'            => $item['jumlah'],
                    'tanggal_masuk'     => $item['tanggal_masuk'],
                    'keterangan'        => $item['keterangan'],
                    'user_id'           => auth()->id(),
                ]);
            }

            // Hitung total nota
            $nota->recalculateTotal();
        });

        $jumlah = count($this->keranjang);

        Notification::make()
            ->title('Stok Masuk Berhasil Disimpan')
            ->body("{$jumlah} item stok masuk berhasil ditambahkan.")
            ->success()
            ->send();

        $this->redirect(StokMasukResource::getUrl('index'));
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function buildProdukLabel(?Produk $produk): string
    {
        if (!$produk) return '—';
        return implode(' - ', array_filter([
            $produk->supplier?->name,
            $produk->kode_produk,
            $produk->nama_produk,
        ]));
    }

    private function updateItemKeterangan(Set $set, Get $get): void
    {
        $produkId = $get('produk_id');
        $jumlah   = $get('jumlah');
        $tanggal  = $get('tanggal_masuk');

        if (!$produkId || !$jumlah || !$tanggal) return;

        $produk = Produk::with('supplier')->find($produkId);
        if (!$produk) return;

        $tgl      = \Carbon\Carbon::parse($tanggal)->format('d/m/Y');
        $supplier = $produk->supplier?->name ?? '';
        $suffix   = $supplier ? " dari supplier {$supplier}" : '';

        $set('keterangan', "Stok masuk {$produk->nama_produk} {$jumlah} item pada {$tgl}{$suffix}");
    }

    /**
     * Total estimasi nilai keranjang
     */
    public function getTotalKeranjangProperty(): string
    {
        $total = collect($this->keranjang)->sum(
            fn ($item) => (float) ($item['harga_beli'] ?? 0) * (int) ($item['jumlah'] ?? 0)
        );
        return 'Rp ' . number_format($total, 0, ',', '.');
    }
}
