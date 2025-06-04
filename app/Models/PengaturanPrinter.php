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
        'windows_print_connector',
        'linux_print_connector',
        'macos_print_connector',
    ];
}
