<?php

namespace App\Filament\Resources\StokMasukResource\Pages;

use App\Filament\Resources\StokMasukResource;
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
use Illuminate\Support\HtmlString;

class CreateStokMasuk extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = StokMasukResource::class;
    protected static string $view     = 'filament.resources.stok-masuk.pages.create-stok-masuk';
    protected static ?string $title   = 'Tambah Stok Masuk';

    // ─── State ────────────────────────────────────────────────────────────────

    public ?array $notaData = [];
    public ?array $itemData = [];
    public array  $keranjang    = [];
    public int    $editingIndex = -1;

    // ─── Mount ────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        $this->notaForm->fill([
            'is_auto_generated' => true,
            'no_nota'           => null,
            'supplier_id'       => null,
            'status'            => NotaPembelian::STATUS_ORDER,
            'is_flash'          => false,
            'catatan_nota'      => '',
        ]);

        $this->resetItemForm();
    }

    // ─── Forms ────────────────────────────────────────────────────────────────

    protected function getForms(): array
    {
        return ['notaForm', 'itemForm'];
    }

    public function notaForm(Form $form): Form
    {
        return $form
            ->schema([
                // ── Baris 1: No. Nota & Supplier ──────────────────────────
                Toggle::make('is_auto_generated')
                    ->label('Generate Nomor Nota Otomatis')
                    ->helperText('Aktifkan untuk membiarkan sistem membuat nomor nota secara otomatis.')
                    ->default(true)
                    ->live()
                    ->afterStateUpdated(function (bool $state, Set $set) {
                        $set('no_nota', $state ? null : '');
                    })
                    ->columnSpanFull(),

                TextInput::make('no_nota')
                    ->label('Nomor Nota')
                    ->required(fn (Get $get) => !$get('is_auto_generated'))
                    ->maxLength(100)
                    ->readOnly(fn (Get $get): bool => (bool) $get('is_auto_generated'))
                    // Nomor hasil generate tidak ditampilkan sebagai preview — nomor final
                    // baru dipastikan aman dari race condition saat benar-benar disimpan
                    // (lihat NotaPembelian::createWithNomorAman), sehingga preview di sini
                    // berisiko berbeda dari nomor yang akhirnya tersimpan.
                    ->placeholder(fn (Get $get) => $get('is_auto_generated')
                        ? '🤖 Nomor dibuat otomatis oleh sistem.'
                        : null)
                    ->helperText(fn (Get $get) => $get('is_auto_generated')
                        ? null
                        : '✏️ Input nomor nota sesuai dokumen dari supplier.')
                    ->dehydrated(fn (Get $get) => !$get('is_auto_generated')),

                Select::make('supplier_id')
                    ->label('Filter Supplier (opsional)')
                    ->options(fn () => Supplier::orderBy('name')->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->placeholder('Semua Supplier')
                    ->helperText('Pilih supplier untuk memfilter daftar produk.')
                    ->live(),

                // ── Baris 2: Status Awal & Flash ──────────────────────────
                \Filament\Forms\Components\Section::make()
                    ->schema([

                        Toggle::make('is_flash')
                            ->label('⚡ Mode Flash (Langsung Selesai)')
                            ->helperText('Aktifkan jika barang sudah di tangan — order, proses, dan selesai diisi hari ini secara otomatis. Cocok untuk pembelian langsung tanpa proses order.')
                            ->default(false)
                            ->live()
                            ->afterStateUpdated(function (bool $state, Set $set) {
                                if ($state) {
                                    $set('status', NotaPembelian::STATUS_SELESAI);
                                } else {
                                    $set('status', NotaPembelian::STATUS_ORDER);
                                }
                            })
                            ->columnSpanFull(),

                        Select::make('status')
                            ->label('Status Awal Order')
                            ->options([
                                NotaPembelian::STATUS_ORDER   => '📋 Order — Pesanan baru, barang belum dikirim',
                                NotaPembelian::STATUS_PROSES  => '🚚 Proses — Barang sedang dalam pengiriman',
                                NotaPembelian::STATUS_SELESAI => '✅ Selesai — Barang sudah diterima',
                            ])
                            ->default(NotaPembelian::STATUS_ORDER)
                            ->required()
                            ->disabled(fn (Get $get) => (bool) $get('is_flash'))
                            ->helperText(fn (Get $get) => $get('is_flash')
                                ? '⚡ Flash mode aktif — status otomatis Selesai'
                                : 'Pilih kondisi awal saat data ini disimpan.')
                            ->dehydrated(),

                        Textarea::make('catatan_nota')
                            ->label('Catatan Order')
                            ->maxLength(500)
                            ->rows(2)
                            ->placeholder('Catatan tambahan untuk order ini (opsional).')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->compact()
                    ->columnSpanFull(),
            ])
            ->columns(2)
            ->statePath('notaData');
    }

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
                            ->options(fn (): array => $this->queryProdukOptions())
                            ->getSearchResultsUsing(fn (string $search): array => $this->queryProdukOptions($search))
                            ->getOptionLabelUsing(fn ($value) => optional(
                                Produk::with('supplier')->find($value),
                                fn ($p) => implode(' | ', array_filter([
                                    $p->supplier?->name,
                                    $p->kode_produk,
                                    $p->barcode,
                                    $p->nama_produk,
                                ]))
                            ))
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                $this->updateItemKeterangan($set, $get);
                                $this->updateHargaDisplay($set, $state);
                            }),

                        \Filament\Forms\Components\Grid::make(2)->schema([

                            TextInput::make('jumlah')
                                ->label('Jumlah Order')
                                ->required()
                                ->numeric()
                                ->minValue(1)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Set $set, Get $get) =>
                                    $this->updateItemKeterangan($set, $get)
                                ),

                            DatePicker::make('tanggal_masuk')
                                ->label('Tanggal Masuk')
                                ->required()
                                ->native(false)
                                ->default(now()->format('Y-m-d'))
                                ->live()
                                ->afterStateUpdated(fn (Set $set, Get $get) =>
                                    $this->updateItemKeterangan($set, $get)
                                ),
                        ]),

                        DatePicker::make('tanggal_kadaluarsa')
                            ->label('Tgl Kadaluarsa (opsional)')
                            ->native(false)
                            ->minDate(fn (Get $get) => $get('tanggal_masuk') ? \Carbon\Carbon::parse($get('tanggal_masuk'))->startOfDay() : now()->startOfDay())
                            ->validationMessages([
                                'after_or_equal' => 'Tanggal kadaluarsa harus setelah atau sama dengan tanggal masuk.',
                            ])
                            ->helperText('Kosongkan jika produk tidak punya tanggal kadaluarsa.')
                            ->live()
                            ->afterStateUpdated(function ($state, Get $get) {
                                if ($state) {
                                    $this->notifyKadaluarsa($get('tanggal_masuk') ?: now()->format('Y-m-d'), $state);
                                }
                            }),

                        \Filament\Forms\Components\Grid::make(2)->schema([
                            TextInput::make('harga_beli_display')
                                ->label('Harga Beli Berlaku')
                                ->prefix('Rp ')
                                ->readOnly()
                                ->dehydrated(false)
                                ->placeholder('—'),

                            TextInput::make('harga_jual_display')
                                ->label('Harga Jual Berlaku')
                                ->prefix('Rp ')
                                ->readOnly()
                                ->dehydrated(false)
                                ->placeholder('—'),
                        ]),

                        \Filament\Forms\Components\Group::make()
                            ->columns(2)
                            ->schema([
                                \Filament\Forms\Components\Placeholder::make('harga_hint')
                                    ->label('')
                                    ->content(new HtmlString('<p class="text-xs text-gray-500 leading-relaxed">Harga di atas adalah harga yang berlaku saat ini. Jika ingin menyesuaikan harga terbaru, silahkan klik tombol <strong>Perbarui Harga</strong> di samping.</p>')),

                                \Filament\Forms\Components\Actions::make([
                                    \Filament\Forms\Components\Actions\Action::make('perbarui_harga')
                                        ->label('Perbarui Harga')
                                        ->icon('heroicon-o-pencil-square')
                                        ->color('warning')
                                        ->size('sm')
                                        ->visible(fn (Get $get) => filled($get('produk_id')))
                                        ->fillForm(function (Get $get): array {
                                            $produkId = $get('produk_id');
                                            $produk   = $produkId ? Produk::find($produkId) : null;
                                            return [
                                                'produk_id'  => (string) $produkId,
                                                'harga_beli' => (int) ($produk?->harga_beli ?? 0),
                                                'harga_jual' => (int) ($produk?->harga_jual ?? 0),
                                            ];
                                        })
                                        ->form([
                                            \Filament\Forms\Components\Hidden::make('produk_id'),

                                            \Filament\Forms\Components\Placeholder::make('ringkasan_produk')
                                                ->label('Ringkasan Produk')
                                                ->content(function (Get $get): HtmlString {
                                                    $produkId = $get('produk_id');
                                                    if (!$produkId) return new HtmlString('');
                                                    $produk = Produk::with(['satuanProduk', 'supplier'])->find($produkId);
                                                    if (!$produk) return new HtmlString('');

                                                    $namaSatuan = $produk->satuanProduk?->nama_satuan ?? 'unit';
                                                    $supplier   = $produk->supplier?->name ?? '—';
                                                    $stok       = number_format($produk->stok, 0, ',', '.');

                                                    return new HtmlString("
                                                        <div style='background:linear-gradient(135deg,#017682 0%,#015a64 100%);border-radius:10px;padding:14px 16px;color:#fff;font-family:system-ui,sans-serif;'>
                                                            <div style='font-size:15px;font-weight:700;margin-bottom:8px;'>{$produk->nama_produk}</div>
                                                            <div style='display:flex;gap:20px;flex-wrap:wrap;'>
                                                                <div>
                                                                    <div style='font-size:10px;color:#a8dde1;text-transform:uppercase;letter-spacing:.6px;font-weight:600;'>Kode</div>
                                                                    <div style='font-size:13px;font-weight:600;'>{$produk->kode_produk}</div>
                                                                </div>
                                                                <div>
                                                                    <div style='font-size:10px;color:#a8dde1;text-transform:uppercase;letter-spacing:.6px;font-weight:600;'>Supplier</div>
                                                                    <div style='font-size:13px;font-weight:600;'>{$supplier}</div>
                                                                </div>
                                                                <div>
                                                                    <div style='font-size:10px;color:#a8dde1;text-transform:uppercase;letter-spacing:.6px;font-weight:600;'>Stok Saat Ini</div>
                                                                    <div style='font-size:13px;font-weight:600;'>{$stok} {$namaSatuan}</div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    ");
                                                }),

                                            \Filament\Forms\Components\Grid::make(2)->schema([
                                                TextInput::make('harga_beli')
                                                    ->label('Harga Beli')
                                                    ->prefix('Rp ')
                                                    ->required()
                                                    ->currencyMask(thousandSeparator: ',', decimalSeparator: '.', precision: 0),

                                                TextInput::make('harga_jual')
                                                    ->label('Harga Jual')
                                                    ->prefix('Rp ')
                                                    ->required()
                                                    ->currencyMask(thousandSeparator: ',', decimalSeparator: '.', precision: 0),
                                            ]),

                                            \Filament\Forms\Components\Placeholder::make('catatan_perbarui')
                                                ->label('')
                                                ->content(new HtmlString('<p class="text-xs text-amber-600">⚠️ Perubahan harga akan langsung berlaku pada produk ini dan berpengaruh pada transaksi baru.</p>')),
                                        ])
                                        ->modalHeading(fn (Get $get): string => 'Perbarui Harga: ' . (Produk::find($get('produk_id'))?->nama_produk ?? '—'))
                                        ->modalWidth('lg')
                                        ->modalSubmitActionLabel('Simpan Harga')
                                        ->action(function (array $data, Get $get, Set $set): void {
                                            $produkId = $get('produk_id');
                                            if (!$produkId) return;

                                            $produk = Produk::find($produkId);
                                            if (!$produk) return;

                                            $produk->update([
                                                'harga_beli' => $data['harga_beli'],
                                                'harga_jual' => $data['harga_jual'],
                                            ]);

                                            $set('harga_beli_display', number_format((int) $data['harga_beli'], 0, '.', ','));
                                            $set('harga_jual_display', number_format((int) $data['harga_jual'], 0, '.', ','));

                                            Notification::make()
                                                ->title('Harga berhasil diperbarui')
                                                ->body('Harga Beli: Rp ' . number_format((int) $data['harga_beli'], 0, '.', ',') . '  |  Harga Jual: Rp ' . number_format((int) $data['harga_jual'], 0, '.', ','))
                                                ->success()
                                                ->send();
                                        }),
                                ]),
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
                                        <div style="border:1.5px dashed #b3dde0;border-radius:10px;padding:28px 20px;text-align:center;background:#f0fafa;">
                                            <div style="font-size:28px;margin-bottom:8px;">📦</div>
                                            <div style="font-size:13px;font-weight:600;color:#017682;margin-bottom:4px;">Pilih produk terlebih dahulu</div>
                                            <div style="font-size:12px;color:#5fa8af;">Analisa stok dan saran order akan muncul di sini.</div>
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
                                ->modalHeading(fn (Get $get) => 'Analisa: ' . (Produk::find($get('produk_id'))?->nama_produk ?? '—'))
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

    // ─── Header Actions ───────────────────────────────────────────────────────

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

    // ─── Keranjang Methods ────────────────────────────────────────────────────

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
        $isFlash = (bool) ($this->notaData['is_flash'] ?? false);
        $status  = $this->notaData['status'] ?? NotaPembelian::STATUS_ORDER;

        $row = [
            'produk_id'     => $produkId,
            'produk_label'  => $this->buildProdukLabel($produk),
            'nama_produk'   => $produk->nama_produk,
            'satuan'        => $produk->satuanProduk?->nama_satuan ?? 'unit',
            'jumlah'        => (int) $data['jumlah'],      // jumlah_order
            'jumlah_diterima' => null,                     // diisi saat selesai
            'catatan_selisih' => '',
            'harga_beli'    => $produk->harga_beli ?? 0,
            'tanggal_masuk' => $data['tanggal_masuk'],
            'tanggal_kadaluarsa' => $data['tanggal_kadaluarsa'] ?? null,
            'keterangan'    => $data['keterangan'] ?? '',
            // Jika flash atau status langsung selesai, jumlah_diterima = jumlah
            'is_flash'      => $isFlash || $status === NotaPembelian::STATUS_SELESAI,
        ];

        if ($row['is_flash'] || $status === NotaPembelian::STATUS_SELESAI) {
            $row['jumlah_diterima'] = $row['jumlah'];
        }

        if ($this->editingIndex >= 0) {
            $this->keranjang[$this->editingIndex] = $row;
            $this->editingIndex = -1;
            Notification::make()->title('Item diperbarui')->success()->send();
        } else {
            $this->keranjang[] = $row;
            Notification::make()->title('Produk ditambahkan ke keranjang')->success()->send();
        }

        $this->resetItemForm();
        $this->dispatch('focus-produk-select');
    }

    public function editKeranjangItem(int $index): void
    {
        if (!isset($this->keranjang[$index])) return;
        $item   = $this->keranjang[$index];
        $produk = Produk::find($item['produk_id']);
        $this->editingIndex = $index;
        $this->itemForm->fill([
            'produk_id'          => $item['produk_id'],
            'jumlah'             => $item['jumlah'],
            'tanggal_masuk'      => $item['tanggal_masuk'],
            'tanggal_kadaluarsa' => $item['tanggal_kadaluarsa'] ?? null,
            'keterangan'         => $item['keterangan'],
            'harga_beli_display' => $produk ? number_format((int) $produk->harga_beli, 0, '.', ',') : null,
            'harga_jual_display' => $produk ? number_format((int) $produk->harga_jual, 0, '.', ',') : null,
        ]);
    }

    public function cancelEdit(): void
    {
        $this->editingIndex = -1;
        $this->resetItemForm();
    }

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

        $notaState = $this->notaForm->getState();
        $isFlash   = (bool) ($notaState['is_flash'] ?? false);
        $status    = $isFlash ? NotaPembelian::STATUS_SELESAI : ($notaState['status'] ?? NotaPembelian::STATUS_ORDER);
        $now       = now();
        $isAutoGenerated = (bool) ($notaState['is_auto_generated'] ?? true);

        try {
            NotaPembelian::createWithNomorAman(function () use ($notaState, $status, $isFlash, $isAutoGenerated, $now) {

                // Tentukan timestamp per status
                $tanggalOrder   = $now;
                $tanggalProses  = in_array($status, [NotaPembelian::STATUS_PROSES, NotaPembelian::STATUS_SELESAI]) ? $now : null;
                $tanggalSelesai = $status === NotaPembelian::STATUS_SELESAI ? $now : null;

                // Nomor nota di-generate ulang di sini (bukan pakai nilai dari saat
                // form dibuka) agar lockForUpdate() benar-benar mengunci baris
                // terakhir yang relevan di dalam transaksi ini.
                $noNota = $isAutoGenerated ? NotaPembelian::generateNoNota() : $notaState['no_nota'];

                // Buat Nota
                $nota = NotaPembelian::create([
                    'no_nota'          => $noNota,
                    'is_auto_generated'=> $isAutoGenerated,
                    'supplier_id'      => $notaState['supplier_id'] ?? null,
                    'tanggal_nota'     => $now->format('Y-m-d'),
                    'keterangan'       => $notaState['catatan_nota'] ?? null,
                    'user_id'          => auth()->id(),
                    'status'           => $status,
                    'is_flash'         => $isFlash,
                    'tanggal_order'    => $tanggalOrder,
                    'tanggal_proses'   => $tanggalProses,
                    'tanggal_selesai'  => $tanggalSelesai,
                ]);

                // Log awal
                $nota->catatLog(null, $status, $this->buildLogAwal($status, $isFlash, $notaState['catatan_nota'] ?? null));

                // Buat item StokMasuk
                foreach ($this->keranjang as $item) {
                    StokMasuk::create([
                        'nota_pembelian_id' => $nota->id,
                        'produk_id'         => $item['produk_id'],
                        'jumlah'            => $item['jumlah'],
                        'jumlah_order'      => $item['jumlah'],
                        'tanggal_masuk'     => $item['tanggal_masuk'],
                        'tanggal_kadaluarsa' => $item['tanggal_kadaluarsa'] ?? null,
                        'keterangan'        => $item['keterangan'],
                        'user_id'           => auth()->id(),
                    ]);
                }

                $nota->recalculateTotal();
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            if (str_contains($e->getMessage(), 'nota_pembelians_no_nota_unique')) {
                Notification::make()
                    ->title('Nomor Nota Sudah Dipakai')
                    ->body($isAutoGenerated
                        ? 'Terjadi bentrok nomor nota karena penyimpanan bersamaan dari device lain. Silakan klik "Simpan Semua" sekali lagi.'
                        : 'Nomor nota yang Anda masukkan sudah dipakai oleh nota lain. Silakan gunakan nomor lain atau aktifkan "Generate Nomor Nota Otomatis".')
                    ->danger()
                    ->persistent()
                    ->send();
                return;
            }
            throw $e;
        }

        Notification::make()
            ->title('Stok Masuk Berhasil Disimpan')
            ->body(count($this->keranjang) . ' item disimpan dengan status ' . NotaPembelian::labelStatus($status) . '.')
            ->success()->send();

        $this->redirect(StokMasukResource::getUrl('index'));
    }

    // ─── Computed Properties ──────────────────────────────────────────────────

    public function getTotalKeranjangProperty(): string
    {
        $total = collect($this->keranjang)->sum(
            fn ($item) => (float) ($item['harga_beli'] ?? 0) * (int) ($item['jumlah'] ?? 0)
        );
        return 'Rp ' . number_format($total, 0, ',', '.');
    }

    public function getStatusLabelProperty(): string
    {
        $isFlash = (bool) ($this->notaData['is_flash'] ?? false);
        $status  = $this->notaData['status'] ?? NotaPembelian::STATUS_ORDER;
        if ($isFlash) return '⚡ Flash (Langsung Selesai)';
        return NotaPembelian::labelStatus($status);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Tampilkan notifikasi peringatan jika tanggal kadaluarsa yang diisi sudah lewat
     * (relatif terhadap tanggal masuk) atau mendekati kadaluarsa (≤ 30 hari).
     */
    private function notifyKadaluarsa(string $tanggalMasuk, ?string $tanggalKadaluarsa): void
    {
        if (!$tanggalKadaluarsa) {
            return;
        }

        $hariSelisih = \Carbon\Carbon::parse($tanggalMasuk)->startOfDay()
            ->diffInDays(\Carbon\Carbon::parse($tanggalKadaluarsa)->startOfDay(), false);

        if ($hariSelisih <= 0) {
            Notification::make()
                ->title('⚠️ Produk Sudah Kadaluarsa')
                ->body('Tanggal kadaluarsa yang diisi sama dengan atau sebelum tanggal masuk — produk ini sudah kadaluarsa.')
                ->danger()
                ->send();
        } elseif ($hariSelisih <= 30) {
            Notification::make()
                ->title('⏰ Produk Akan Segera Kadaluarsa')
                ->body("Produk ini akan kadaluarsa dalam {$hariSelisih} hari.")
                ->warning()
                ->send();
        }
    }

    /**
     * Daftar opsi produk untuk Select 'produk_id' — dipakai sebagai daftar default
     * (saat dropdown dibuka, sebelum mengetik) maupun hasil pencarian live.
     * Difilter oleh supplier_id jika filter supplier dipilih di notaForm.
     */
    private function queryProdukOptions(?string $search = null): array
    {
        $supplierId = $this->notaData['supplier_id'] ?? null;

        return Produk::query()
            ->with('supplier')
            ->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))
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
                $p->id => implode(' | ', array_filter([
                    $p->supplier?->name,
                    $p->kode_produk,
                    $p->barcode,
                    $p->nama_produk,
                ])),
            ])
            ->toArray();
    }

    private function buildProdukLabel(?Produk $produk): string
    {
        if (!$produk) return '—';
        return implode(' | ', array_filter([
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

        $tgl    = \Carbon\Carbon::parse($tanggal)->format('d/m/Y');
        $sup    = $produk->supplier?->name ?? '';
        $suffix = $sup ? " dari supplier {$sup}" : '';
        $set('keterangan', "Stok masuk {$produk->nama_produk} {$jumlah} item pada {$tgl}{$suffix}");
    }

    private function resetItemForm(): void
    {
        $this->itemForm->fill([
            'produk_id'          => null,
            'jumlah'             => null,
            'tanggal_masuk'      => now()->format('Y-m-d'),
            'tanggal_kadaluarsa' => null,
            'keterangan'         => '',
            'harga_beli_display' => null,
            'harga_jual_display' => null,
        ]);
    }

    private function updateHargaDisplay(Set $set, $produkId): void
    {
        if (!$produkId) {
            $set('harga_beli_display', null);
            $set('harga_jual_display', null);
            return;
        }

        $produk = Produk::find($produkId);
        if (!$produk) return;

        $set('harga_beli_display', number_format((int) $produk->harga_beli, 0, '.', ','));
        $set('harga_jual_display', number_format((int) $produk->harga_jual, 0, '.', ','));
    }

    private function buildLogAwal(string $status, bool $isFlash, ?string $catatan): string
    {
        if ($isFlash) {
            return '⚡ Flash mode — order, proses, dan selesai dicatat hari ini.' . ($catatan ? ' ' . $catatan : '');
        }
        return match ($status) {
            NotaPembelian::STATUS_ORDER   => 'Order dibuat.' . ($catatan ? ' ' . $catatan : ''),
            NotaPembelian::STATUS_PROSES  => 'Order dibuat dan langsung diproses.' . ($catatan ? ' ' . $catatan : ''),
            NotaPembelian::STATUS_SELESAI => 'Order dibuat dan langsung diselesaikan.' . ($catatan ? ' ' . $catatan : ''),
            default => $catatan ?? '',
        };
    }
}
