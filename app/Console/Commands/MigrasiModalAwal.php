<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PengaturanToko;
use App\Models\Pemasukan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;


class MigrasiModalAwal extends Command
{
    protected $signature = 'migrasi:modal-awal';
    protected $description = 'Migrasi modal_awal dari pengaturan_tokos ke tabel pemasukans';

    public function handle()
    {
        $this->info("========================================");
        $this->info("MIGRASI MODAL AWAL");
        $this->info("========================================");
        $this->newLine();

        // Cek apakah sudah ada saldo awal di pemasukan
        $existingSaldoAwal = Pemasukan::saldoAwal()->count();

        if ($existingSaldoAwal > 0) {
            $this->warn("⚠️  Sudah ada {$existingSaldoAwal} data saldo awal di tabel pemasukan!");
            if (!$this->confirm('Apakah Anda tetap ingin melanjutkan migrasi?')) {
                return 0;
            }
        }

        // Ambil modal_awal dari pengaturan_tokos
        $pengaturan = PengaturanToko::first();

        if (!$pengaturan || $pengaturan->modal_awal <= 0) {
            $this->error("❌ Tidak ada modal awal di pengaturan toko atau nilainya 0!");
            return 1;
        }

        $modalAwal = $pengaturan->modal_awal;

        $this->info("Modal Awal yang akan dimigrasi: Rp " . number_format($modalAwal, 0, ',', '.'));
        $this->newLine();

        if (!$this->confirm('Lanjutkan migrasi?')) {
            return 0;
        }

        try {
            DB::beginTransaction();

            // Buat data pemasukan baru
            $pemasukan = Pemasukan::create([
                'tipe_pemasukan' => 'saldo_awal',
                'tanggal' => now()->startOfYear(), // Atau sesuaikan dengan tanggal yang diinginkan
                'jumlah' => $modalAwal,
                'keterangan' => 'Saldo awal - Migrasi otomatis dari pengaturan toko',
                'is_saldo_awal' => true,
                'user_id' => Auth::id() ?? 1,
            ]);

            // Set modal_awal di pengaturan_tokos menjadi 0 (deprecated)
            $pengaturan->update(['modal_awal' => 0]);

            DB::commit();

            $this->newLine();
            $this->info("✅ MIGRASI BERHASIL!");
            $this->info("Data pemasukan ID: {$pemasukan->id}");
            $this->info("Modal awal di pengaturan_tokos sudah di-reset ke 0");
            $this->newLine();

            return 0;
        } catch (\Exception $e) {
            DB::rollBack();

            $this->error("❌ MIGRASI GAGAL!");
            $this->error("Error: " . $e->getMessage());

            return 1;
        }
    }
}
