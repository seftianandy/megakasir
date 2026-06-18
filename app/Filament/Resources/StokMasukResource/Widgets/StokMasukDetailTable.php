<?php

namespace App\Filament\Resources\StokMasukResource\Widgets;

use App\Models\StokMasuk;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class StokMasukDetailTable extends BaseWidget
{
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /** ID nota yang sedang di-filter. null = tanpa nota (data lama) */
    public ?int $notaId = null;

    /** Jika true, tampilkan stok yang nota_pembelian_id IS NULL */
    public bool $tanpaNota = false;

    public string $searchQuery = '';

    public function mount(?int $notaId = null, bool $tanpaNota = false): void
    {
        $this->notaId = $notaId;
        $this->tanpaNota = $tanpaNota;
    }

    /**
     * Listener agar parent (ListStokMasuks) bisa update notaId via dispatch
     */
    protected function getListeners(): array
    {
        return [
            'stokDetailNotaChanged' => 'updateNota',
        ];
    }

    public function updateNota(?int $notaId, bool $tanpaNota = false): void
    {
        $this->notaId    = $notaId;
        $this->tanpaNota = $tanpaNota;
        $this->resetTable();
    }

    protected function getTableQuery(): Builder
    {
        $query = StokMasuk::query()
            ->with([
                'produk.satuanProduk',
                'produk.hargaEceran.satuanPaket',
                'produk.hargaEceran.satuanEceran',
                'produk.kategoriProduk',
                'produk.supplier',
                'satuan',
                'user',
                'notaPembelian',
            ])
            ->withoutGlobalScopes();

        if ($this->tanpaNota) {
            // Tampilkan stok lama tanpa nota
            $query->whereNull('nota_pembelian_id');
        } elseif ($this->notaId) {
            $query->where('nota_pembelian_id', $this->notaId);
        } else {
            // Tidak ada pilihan — tampilkan kosong
            $query->whereRaw('1 = 0');
        }

        return $query->orderByDesc('tanggal_masuk')->orderByDesc('id');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                Tables\Columns\TextColumn::make('produk.kode_produk')
                    ->label('Kode')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('produk.nama_produk')
                    ->label('Nama Produk')
                    ->description(fn ($record) => $record->produk?->trashed() ? '(Produk dihapus)' : null)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('produk.supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('jumlah_order')
                    ->label('Jml Order')
                    ->numeric()
                    ->alignCenter()
                    ->hidden(fn () => $this->tanpaNota)
                    ->formatStateUsing(function (StokMasuk $record): string {
                        $satuan = $record->satuan?->nama_satuan ?? $record->produk?->satuanProduk?->nama_satuan ?? 'unit';
                        return number_format($record->jumlah_order ?? $record->jumlah, 0, ',', '.') . ' ' . $satuan;
                    }),

                // Kolom Jumlah untuk data lama (tanpa nota)
                Tables\Columns\TextColumn::make('jumlah')
                    ->label('Jumlah')
                    ->numeric()
                    ->alignCenter()
                    ->hidden(fn () => !$this->tanpaNota)
                    ->formatStateUsing(function (StokMasuk $record): string {
                        $satuan = $record->satuan?->nama_satuan ?? $record->produk?->satuanProduk?->nama_satuan ?? 'unit';
                        return number_format($record->jumlah, 0, ',', '.') . ' ' . $satuan;
                    }),                Tables\Columns\TextColumn::make('jumlah_diterima')
                    ->label('Jml Diterima')
                    ->numeric()
                    ->alignCenter()
                    ->hidden(fn () => $this->tanpaNota)
                    ->formatStateUsing(function (StokMasuk $record): string {
                        if ($record->jumlah_diterima === null) return '—';
                        $satuan = $record->satuan?->nama_satuan ?? $record->produk?->satuanProduk?->nama_satuan ?? 'unit';
                        return number_format($record->jumlah_diterima, 0, ',', '.') . ' ' . $satuan;
                    })
                    ->color(fn ($record) => $record->jumlah_diterima !== null ? 'success' : 'gray'),

                Tables\Columns\TextColumn::make('selisih')
                    ->label('Selisih')
                    ->alignCenter()
                    ->hidden(fn () => $this->tanpaNota)
                    ->formatStateUsing(function (StokMasuk $record): string {
                        if ($record->selisih === null) return '—';
                        if ($record->selisih == 0) return 'Sesuai';
                        return ($record->selisih > 0 ? '+' : '') . number_format($record->selisih, 0, ',', '.');
                    })
                    ->color(fn ($record) => match (true) {
                        $record->selisih === null => 'gray',
                        $record->selisih == 0     => 'success',
                        $record->selisih > 0      => 'info',
                        default                   => 'danger',
                    })
                    ->description(fn ($record) => $record->catatan_selisih ?: null),

                Tables\Columns\TextColumn::make('sisa_jumlah')
                    ->label('Sisa Stok')
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(function (StokMasuk $record): string {
                        if (!$record->produk) return number_format($record->sisa_jumlah ?? 0, 0, ',', '.');
                        if (!$record->produk->has_harga_eceran) {
                            $satuan = $record->satuan?->nama_satuan ?? $record->produk->satuanProduk?->nama_satuan ?? 'unit';
                            return number_format($record->sisa_jumlah ?? 0, 0, ',', '.') . ' ' . $satuan;
                        }
                        $hargaEceran = $record->produk->hargaEceran->firstWhere('is_active', true);
                        if (!$hargaEceran || !$record->sisa_terkecil) return '0';
                        $satuanPaket  = $hargaEceran->satuanPaket?->nama_satuan ?? 'Pack';
                        $satuanEceran = $hargaEceran->satuanEceran?->nama_satuan ?? 'Pcs';
                        $jpp = $hargaEceran->jumlah_per_paket ?? 1;
                        $sisa = $record->sisa_terkecil;
                        $pak  = floor($sisa / $jpp);
                        $ece  = $sisa % $jpp;
                        if ($pak > 0 && $ece > 0) return "{$pak} {$satuanPaket} + {$ece} {$satuanEceran}";
                        if ($pak > 0) return "{$pak} {$satuanPaket}";
                        return "{$ece} {$satuanEceran}";
                    })
                    ->description(function (StokMasuk $record): ?string {
                        if ($record->produk?->has_harga_eceran && ($record->sisa_terkecil ?? 0) > 0) {
                            $hargaEceran = $record->produk->hargaEceran->firstWhere('is_active', true);
                            if ($hargaEceran) {
                                $satuanEceran = $hargaEceran->satuanEceran?->nama_satuan ?? 'pcs';
                                return "Total: " . number_format($record->sisa_terkecil, 0, ',', '.') . " {$satuanEceran}";
                            }
                        }
                        return null;
                    })
                    ->badge()
                    ->color(function (StokMasuk $record): string {
                        $sisa  = $record->sisa_terkecil ?? $record->sisa_jumlah ?? 0;
                        $total = $record->jumlah_terkecil ?? $record->jumlah ?? 1;
                        if ($sisa <= 0) return 'danger';
                        if ($sisa <= $total * 0.3) return 'warning';
                        return 'success';
                    }),

                Tables\Columns\TextColumn::make('harga_beli')
                    ->label('Harga/Item')
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('total_nilai')
                    ->label('Total Nilai')
                    ->state(fn (StokMasuk $record): float => ($record->harga_beli ?? 0) * ($record->jumlah ?? 0))
                    ->money('IDR')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('tanggal_masuk')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('keterangan')
                    ->searchable()
                    ->limit(40)
                    ->tooltip(fn ($record) => $record->keterangan)
                    ->toggleable()
                    ->wrap(),
            ])
            ->defaultSort('tanggal_masuk', 'desc')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25);
    }
}
