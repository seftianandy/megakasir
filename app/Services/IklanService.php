<?php

namespace App\Services;

use App\Models\Iklan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IklanService
{
    public function activeImages(): Collection
    {
        return Iklan::query()
            ->gambar()
            ->aktif()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }

    public function activeVideo(): ?Iklan
    {
        return Iklan::query()
            ->video()
            ->aktif()
            ->latest('updated_at')
            ->first();
    }

    public function setActive(Iklan $iklan, bool $state): void
    {
        // Transaksi + row lock: memastikan operasi "matikan yang lain lalu
        // nyalakan ini" atomik bila dua toggle diproses nyaris bersamaan.
        DB::transaction(function () use ($iklan, $state) {
            Iklan::query()->lockForUpdate()->get();

            if ($state) {
                if ($iklan->tipe === 'video') {
                    // Aktifkan video → nonaktifkan semua iklan lain (gambar & video)
                    Iklan::query()
                        ->whereKeyNot($iklan->id)
                        ->update(['aktif' => false]);
                } else {
                    // Aktifkan gambar → nonaktifkan semua video
                    // (beberapa gambar boleh aktif sekaligus untuk carousel)
                    Iklan::query()
                        ->video()
                        ->update(['aktif' => false]);
                }
            }

            $iklan->forceFill(['aktif' => $state])->save();
        });
    }
}
