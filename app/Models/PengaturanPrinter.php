<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengaturanPrinter extends Model
{
    use HasFactory;

    protected $table = 'pengaturan_printers';

    protected $fillable = [
        'nama_printer',
        'tipe_koneksi',
        'windows_print_connector',
        'linux_print_connector',
        'macos_print_connector',
    ];

    /**
     * Check apakah tipe koneksi bluetooth
     */
    public function isBluetooth(): bool
    {
        return $this->tipe_koneksi === 'bluetooth';
    }

    /**
     * Check apakah tipe koneksi local
     */
    public function isLocal(): bool
    {
        return $this->tipe_koneksi === 'local';
    }

    public function isThermalAgent(): bool
    {
        return $this->tipe_koneksi === 'thermal_agent';
    }
}
