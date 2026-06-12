<?php

namespace App\Services;

use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;

class TransaksiService
{
    public function __construct(
        protected JurnalService $jurnalService
    ) {}

    public function buatTransaksi(array $header, array $details): Transaksi
    {
        return DB::transaction(function () use ($header, $details) {

            // 1️⃣ Simpan transaksi (HEADER)
            $transaksi = Transaksi::create($header);

            // 2️⃣ Simpan detail (FIFO + HPP terjadi DI SINI)
            foreach ($details as $detail) {
                $transaksi->detailTransaksi()->create($detail);
            }

            // 3️⃣ Reload relasi agar HPP pasti ada
            $transaksi->load('detailTransaksi');

            // 🔒 VALIDASI WAJIB
            $totalHpp = $transaksi->detailTransaksi->sum('total_hpp');

            if ($totalHpp <= 0) {
                throw new \Exception('HPP belum terhitung, transaksi dibatalkan');
            }

            // 4️⃣ Buat jurnal JIKA LUNAS
            if (
                $transaksi->status_transaksi !== 'batal' &&
                $transaksi->status_pembayaran === 'lunas'
            ) {
                $this->jurnalService->penjualanTunai($transaksi);
            }

            return $transaksi;
        });
    }
}
