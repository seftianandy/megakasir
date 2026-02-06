<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// ============================================
// Model KodeDiskon
// ============================================
class KodeDiskon extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kode_diskon';

    protected $fillable = [
        'kode',
        'nama_diskon',
        'tipe_diskon',
        'nilai_diskon',
        'minimal_pembelian',
        'tanggal_mulai',
        'tanggal_berakhir',
        'maksimal_penggunaan',
        'jumlah_terpakai',
        'is_active',
        'keterangan',
    ];

    protected $casts = [
        'nilai_diskon' => 'decimal:2',
        'minimal_pembelian' => 'decimal:2',
        'tanggal_mulai' => 'date',
        'tanggal_berakhir' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Validasi apakah kode diskon masih bisa digunakan
     */
    public function isValid($totalBelanja = 0): bool
    {
        if (!$this->is_active) {
            return false;
        }

        // Cek tanggal
        $now = now()->startOfDay();
        if ($this->tanggal_mulai && $now->lt($this->tanggal_mulai)) {
            return false;
        }
        if ($this->tanggal_berakhir && $now->gt($this->tanggal_berakhir)) {
            return false;
        }

        // Cek maksimal penggunaan
        if ($this->maksimal_penggunaan && $this->jumlah_terpakai >= $this->maksimal_penggunaan) {
            return false;
        }

        // Cek minimal pembelian
        if ($this->minimal_pembelian && $totalBelanja < $this->minimal_pembelian) {
            return false;
        }

        return true;
    }

    /**
     * Hitung nilai diskon
     */
    public function hitungDiskon($totalBelanja): float
    {
        if ($this->tipe_diskon === 'persen') {
            return ($totalBelanja * $this->nilai_diskon) / 100;
        }

        return $this->nilai_diskon;
    }
}
