<?php

namespace App\Traits;

use App\Models\JurnalUmum;

trait HasJurnal
{
    public function jurnal()
    {
        return $this->morphOne(JurnalUmum::class, 'referensi');
    }
}
