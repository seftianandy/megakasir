<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Models\Transaksi;
use App\Models\Produk;
use App\Filament\Clusters\Pelaporan;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Actions\Action;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Illuminate\Support\Facades\Log;
use App\Traits\HasPrintStruk;

class DetailTransaksiPage extends Page implements HasForms
{
    use HasPageShield, InteractsWithForms, HasPrintStruk;

    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.clusters.pelaporan.pages.detail-transaksi-page';

    protected static ?string $cluster = Pelaporan::class;

    public ?int $id = null;
    public Transaksi $transaksi;

    // Form state untuk pembayaran kasbon
    public $jumlah_bayar = 0;
    public $metode_pembayaran_id = null;
    public $catatan_pembayaran = '';

    protected $listeners = [
        'print-success' => 'onPrintSuccess',
        'print-failed'  => 'onPrintFailed',
    ];

    public function mount(): void
    {
        $id = request()->query('id');

        $this->transaksi = Transaksi::with([
            'detailTransaksi.produk',
            'detailTransaksi.satuan',
            'detailTransaksi.fifoDetails.stokMasuk',
            'user',
            'pelanggan',
            'metodePembayaran',
            'kodeDiskon',
            'pajakPpn',
            'shiftKerja',
            'pembayaranKasbon.metodePembayaran',
            'pembayaranKasbon.user'
        ])->findOrFail($id);
    }

    protected function loadTransaksi(): void
    {
        $this->transaksi = Transaksi::withTrashed()
            ->withoutGlobalScopes()
            ->with([
                'detailTransaksi.produk',
                'detailTransaksi.satuan',
                'detailTransaksi.fifoDetails.stokMasuk',
                'user',
                'pelanggan',
                'metodePembayaran',
                'kodeDiskon',
                'pajakPpn',
                'shiftKerja',
                'pembayaranKasbon.metodePembayaran',
                'pembayaranKasbon.user',
            ])
            ->findOrFail($this->transaksi->id);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('batalkanTransaksi')
                ->label('Batalkan Transaksi')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn () => !in_array($this->transaksi->status_transaksi, ['batal']))
                ->requiresConfirmation()
                ->modalHeading('Batalkan Transaksi')
                ->modalDescription('Apakah Anda yakin ingin membatalkan transaksi ini? Stok produk akan dikembalikan.')
                ->modalSubmitActionLabel('Ya, Batalkan')
                ->form([
                    Textarea::make('alasan_pembatalan')
                        ->label('Alasan Pembatalan')
                        ->required()
                        ->rows(3)
                        ->placeholder('Masukkan alasan pembatalan transaksi...')
                ])
                ->action(function (array $data) {
                    $this->batalkanTransaksi($data['alasan_pembatalan']);
                }),

            Action::make('tambahPembayaran')
                ->label('Tambah Pembayaran')
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->visible(fn () => in_array($this->transaksi->status_pembayaran, ['kasbon', 'cicilan'])
                    && $this->transaksi->sisa_pembayaran > 0
                    && $this->transaksi->status_transaksi !== 'batal')
                ->form([
                    TextInput::make('jumlah_bayar')
                        ->label('Jumlah Pembayaran')
                        ->numeric()
                        ->required()
                        ->prefix('Rp')
                        ->minValue(1)
                        ->maxValue(fn () => $this->transaksi->sisa_pembayaran)
                        ->helperText(fn () => 'Kurang pembayaran: Rp ' . number_format($this->transaksi->sisa_pembayaran, 0, ',', '.')),

                    Select::make('metode_pembayaran_id')
                        ->label('Metode Pembayaran')
                        ->required()
                        ->options(function () {
                            return \App\Models\MetodePembayaran::pluck('nama_metode', 'id');
                        }),

                    Textarea::make('catatan_pembayaran')
                        ->label('Catatan')
                        ->rows(2)
                        ->placeholder('Catatan pembayaran (opsional)'),
                ])
                ->action(function (array $data) {
                    $this->tambahPembayaran($data);
                }),
        ];
    }

    public function batalkanTransaksi(string $alasan): void
    {
        try {
            DB::beginTransaction();

            Log::info('Mulai batalkan transaksi', ['transaksi_id' => $this->transaksi->id]);
            // 1. Kembalikan stok produk
            foreach ($this->transaksi->detailTransaksi as $detail) {
                $produk = Produk::find($detail->produk_id);

                if ($produk) {
                    $isJasa = strtolower($produk->kategoriProduk->nama_kategori ?? '') === 'jasa';

                    // Hanya kembalikan stok jika bukan jasa
                    if (!$isJasa) {
                        // Kembalikan stok total produk
                        $produk->increment('stok', $detail->qty_real);

                        // Kembalikan stok FIFO
                        foreach ($detail->fifoDetails as $fifo) {
                            $fifo->stokMasuk->increment('sisa_jumlah', $fifo->jumlah);
                        }
                    }
                }
            }

            // 2. Update status transaksi
            $this->transaksi->update([
                'status_transaksi' => 'batal',
                'dibatalkan_pada' => now(),
                'dibatalkan_oleh' => Auth::id(),
                'alasan_pembatalan' => $alasan,
            ]);

            Log::info('Transaksi diupdate', ['status' => $this->transaksi->status_transaksi]);

            $this->transaksi = Transaksi::withTrashed()
                                        ->withoutGlobalScopes()
                                        ->find($this->transaksi->id);

            $this->transaksi->refresh();

            // 3. Kembalikan jumlah terpakai kode diskon
            if ($this->transaksi->kodeDiskon) {
                $this->transaksi->kodeDiskon->decrement('jumlah_terpakai');
            }

            DB::commit();
            Log::info('Commit berhasil');

            Notification::make()
                ->title('Transaksi berhasil dibatalkan')
                ->success()
                ->send();

            // Refresh data
            $this->loadTransaksi();

        } catch (\Exception $e) {
            DB::rollBack();

            Notification::make()
                ->title('Gagal membatalkan transaksi')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function tambahPembayaran(array $data): void
    {
        try {
            DB::beginTransaction();

            $jumlahBayar = (int) $data['jumlah_bayar'];
            $sisaPembayaran = $this->transaksi->sisa_pembayaran;

            $shift = \App\Models\ShiftKerja::active()->first();

            if (!$shift) {
                throw new \Exception('Tidak ada shift aktif');
            }

            // Validasi
            if ($jumlahBayar > $sisaPembayaran) {
                throw new \Exception('Jumlah pembayaran melebihi sisa yang harus dibayar.');
            }

            // Tentukan status pembayaran setelah ini
            $statusBaru = ($jumlahBayar >= $sisaPembayaran) ? 'lunas' : $this->transaksi->status_pembayaran;
            $sisaBaru = $sisaPembayaran - $jumlahBayar;

            // Catat pembayaran
            $this->transaksi->pembayaranKasbon()->create([
                'pelanggan_id' => $this->transaksi->pelanggan_id,
                'jumlah_bayar' => $jumlahBayar,
                'metode_pembayaran_id' => $data['metode_pembayaran_id'],
                'user_id' => Auth::id(),
                'shift_id' => \App\Models\ShiftKerja::where('is_active', true)->first()?->id,
                'status' => $statusBaru === 'lunas' ? 'lunas' : 'sebagian',
                'catatan' => $data['catatan_pembayaran'] ?? 'Pembayaran cicilan',
                'tanggal_bayar' => now(),
            ]);

            // Update transaksi
            $this->transaksi->update([
                'total_bayar' => $this->transaksi->total_bayar + $jumlahBayar,
                'sisa_pembayaran' => $sisaBaru,
                'status_pembayaran' => $statusBaru,
            ]);

            DB::commit();

            Notification::make()
                ->title('Pembayaran berhasil ditambahkan')
                ->body($statusBaru === 'lunas' ? 'Transaksi telah lunas!' : 'Pembayaran kurang: Rp ' . number_format($sisaBaru, 0, ',', '.'))
                ->success()
                ->send();

            // Refresh data
            $this->loadTransaksi();

        } catch (\Exception $e) {
            DB::rollBack();

            Notification::make()
                ->title('Gagal menambah pembayaran')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function cetakStruk(): void
    {
        $this->printStruk($this->transaksi);
    }

    public function cetakInvoice()
    {
        return redirect()->route('transaksi.cetak-invoice', $this->transaksi->id);
    }
}
