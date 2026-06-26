<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\StokMasuk;
use App\Models\Pengeluaran;
use App\Models\OpeningBalance;
use App\Filament\Clusters\Pelaporan;
use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\NeracaExport;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LaporanNeraca extends Page implements HasForms
{
    use InteractsWithForms, HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-scale';
    protected static string $view = 'filament.clusters.pelaporan.pages.laporan-neraca';
    protected static ?string $cluster = Pelaporan::class;
    protected static ?int $navigationSort = 7;
    protected static ?string $navigationLabel = 'Laporan Neraca';

    public ?string $tanggalMulai = null;
    public ?string $tanggalAkhir = null;

    public function mount(): void
    {
        $this->tanggalMulai = now()->startOfMonth()->toDateString();
        $this->tanggalAkhir = now()->toDateString();
    }

    protected function endOf(?string $tanggal): Carbon
    {
        return Carbon::parse($tanggal)->endOfDay();
    }

    protected function getEndOfDate(): Carbon
    {
        return $this->endOf($this->tanggalAkhir);
    }

    protected function getFormSchema(): array
    {
        return [
            \Filament\Forms\Components\Grid::make(2)->schema([
                DatePicker::make('tanggalMulai')
                    ->label('Tanggal Mulai')
                    ->native(false)
                    ->required()
                    ->maxDate(now())
                    ->reactive()
                    ->debounce(500),
                DatePicker::make('tanggalAkhir')
                    ->label('Tanggal Akhir')
                    ->native(false)
                    ->required()
                    ->minDate(fn (\Filament\Forms\Get $get) => $get('tanggalMulai'))
                    ->maxDate(now())
                    ->reactive()
                    ->debounce(500),
            ]),
        ];
    }

    // ========== HELPER: SALDO AKUN DARI JURNAL (BUKU BESAR) ==========
    /**
     * Saldo sebuah akun s/d tanggal tertentu, dihitung dari jurnal_details.
     * $debitNormal = true untuk akun bersaldo normal debit (aset, beban);
     * false untuk akun bersaldo normal kredit (kewajiban, modal, pendapatan).
     */
    protected function saldoAkun(string $kode, bool $debitNormal, Carbon $sampai): float
    {
        $akun = \App\Models\Akun::where('kode', $kode)->first();
        if (! $akun) {
            return 0.0;
        }

        $row = DB::table('jurnal_details')
            ->join('jurnal_umums', 'jurnal_details.jurnal_umum_id', '=', 'jurnal_umums.id')
            ->where('jurnal_details.akun_id', $akun->id)
            ->where('jurnal_umums.tanggal', '<=', $sampai)
            ->selectRaw('COALESCE(SUM(jurnal_details.debit),0) AS d, COALESCE(SUM(jurnal_details.kredit),0) AS k')
            ->first();

        $debit = (float) ($row->d ?? 0);
        $kredit = (float) ($row->k ?? 0);

        return $debitNormal ? ($debit - $kredit) : ($kredit - $debit);
    }

    /**
     * Hitung seluruh pos Neraca s/d satu tanggal (snapshot point-in-time).
     * Laba Tahun Berjalan = Pendapatan (401,402) − Beban (501,502); setelah
     * Tutup Buku akun nominal bersaldo 0 sehingga hanya menyisakan laba berjalan.
     */
    protected function hitungNeraca(Carbon $sampai): array
    {
        $kas        = $this->saldoAkun('101', true, $sampai);
        $piutang    = $this->saldoAkun('102', true, $sampai);
        $persediaan = $this->saldoAkun('103', true, $sampai);
        $totalAktivaLancar = $kas + $piutang + $persediaan;
        $aktivaTetap = 0.0;
        $totalAktiva = $totalAktivaLancar + $aktivaTetap;

        $utang = $this->saldoAkun('201', false, $sampai);
        $totalKewajiban = $utang;

        $modalAwal = $this->saldoAkun('301', false, $sampai);
        $labaBerjalan = ($this->saldoAkun('401', false, $sampai) + $this->saldoAkun('402', false, $sampai))
            - ($this->saldoAkun('501', true, $sampai) + $this->saldoAkun('502', true, $sampai));
        $labaDitahan = $this->saldoAkun('302', false, $sampai) + $labaBerjalan;
        $penarikanModal = 0.0;
        $totalModal = $modalAwal + $labaDitahan - $penarikanModal;
        $totalPassiva = $totalKewajiban + $totalModal;

        return [
            'kas' => $kas,
            'piutang' => $piutang,
            'persediaan_barang' => $persediaan,
            'total_aktiva_lancar' => $totalAktivaLancar,
            'aktiva_tetap' => $aktivaTetap,
            'total_aktiva' => $totalAktiva,
            'utang' => $utang,
            'total_kewajiban' => $totalKewajiban,
            'modal_awal' => $modalAwal,
            'laba_berjalan' => $labaBerjalan,
            'laba_ditahan' => $labaDitahan,
            'penarikan_modal' => $penarikanModal,
            'total_modal' => $totalModal,
            'total_passiva' => $totalPassiva,
            'selisih' => $totalAktiva - $totalPassiva,
            'balance' => abs($totalAktiva - $totalPassiva) < 0.01,
        ];
    }

    // ===== Snapshot posisi awal & akhir periode (Neraca Komparatif) =====
    public function getAwalProperty(): array
    {
        return $this->hitungNeraca($this->endOf($this->tanggalMulai));
    }

    public function getAkhirProperty(): array
    {
        return $this->hitungNeraca($this->endOf($this->tanggalAkhir));
    }

    // ===== Konvenien: nilai per tanggal akhir (status & analisis rasio) =====
    public function getKasProperty(): float { return $this->akhir['kas']; }
    public function getPiutangProperty(): float { return $this->akhir['piutang']; }
    public function getPersediaanBarangProperty(): float { return $this->akhir['persediaan_barang']; }
    public function getTotalAktivaLancarProperty(): float { return $this->akhir['total_aktiva_lancar']; }
    public function getAktivaTetapProperty(): float { return $this->akhir['aktiva_tetap']; }
    public function getTotalAktivaProperty(): float { return $this->akhir['total_aktiva']; }
    public function getUtangProperty(): float { return $this->akhir['utang']; }
    public function getTotalKewajibanProperty(): float { return $this->akhir['total_kewajiban']; }
    public function getModalAwalProperty(): float { return $this->akhir['modal_awal']; }
    public function getLabaBerjalanProperty(): float { return $this->akhir['laba_berjalan']; }
    public function getLabaDitahanProperty(): float { return $this->akhir['laba_ditahan']; }
    public function getPenarikanModalProperty(): float { return $this->akhir['penarikan_modal']; }
    public function getTotalModalProperty(): float { return $this->akhir['total_modal']; }
    public function getTotalPassivaProperty(): float { return $this->akhir['total_passiva']; }

    public function getNeracaBalanceProperty(): bool { return $this->akhir['balance']; }
    public function getSelisihProperty(): float { return $this->akhir['selisih']; }

    /**
     * Paket data untuk export (Neraca Komparatif: posisi awal vs akhir).
     */
    protected function exportData(): array
    {
        return [
            'tanggal_mulai' => $this->tanggalMulai,
            'tanggal_akhir' => $this->tanggalAkhir,
            'awal' => $this->awal,
            'akhir' => $this->akhir,
            'neraca_balance' => $this->akhir['balance'],
            'selisih' => $this->akhir['selisih'],
        ];
    }

    public function exportExcel()
    {
        $toko = \App\Models\PengaturanToko::first();

        return Excel::download(
            new NeracaExport($this->exportData(), $toko),
            'laporan-neraca-' . $this->tanggalMulai . '-sd-' . $this->tanggalAkhir . '.xlsx'
        );
    }

    public function exportPDF()
    {
        $toko = \App\Models\PengaturanToko::first();

        $data = $this->exportData();
        $data['toko'] = $toko;

        $pdf = Pdf::loadView('exports.laporan-neraca', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->download('laporan-neraca-' . $this->tanggalMulai . '-sd-' . $this->tanggalAkhir . '.pdf');
    }
}
