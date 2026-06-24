<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StokPenyesuaian extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'stok_penyesuaians';

    protected $fillable = [
        'opname_stok_id',
        'produk_id',
        'stok_sistem',
        'stok_fisik',
        'selisih',
        'keterangan',
        'tanggal_penyesuaian',
        'user_id',
        'stok_keluar_id', // Referensi ke stok keluar (jika kekurangan)
    ];

    protected $casts = [
        'tanggal_penyesuaian' => 'date',
        'stok_sistem' => 'integer',
        'stok_fisik' => 'integer',
        'selisih' => 'integer',
    ];

    // Relasi
    public function opnameStok()
    {
        return $this->belongsTo(OpnameStok::class, 'opname_stok_id');
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function stokKeluar()
    {
        return $this->belongsTo(StokKeluar::class, 'stok_keluar_id');
    }

    // Hook saat penyesuaian dibuat
    protected static function booted()
    {
        static::creating(function ($penyesuaian) {
            // Validasi stok sistem sesuai dengan database
            $produk = Produk::find($penyesuaian->produk_id);
            if ($produk) {
                $penyesuaian->stok_sistem = $produk->stok;
                $penyesuaian->selisih = $penyesuaian->stok_fisik - $penyesuaian->stok_sistem;
            }
        });

        static::created(function ($penyesuaian) {
            try {
                $produk = $penyesuaian->produk;

                // Jika ada kelebihan stok (selisih > 0)
                if ($penyesuaian->selisih > 0) {
                    // Buat stok masuk tambahan dengan FIFO
                    // PENTING: Jangan increment stok di sini, biarkan StokMasuk observer yang handle.
                    // `selisih` sudah dalam satuan terkecil (dibandingkan langsung dengan produk->stok
                    // yang juga satuan terkecil), jadi satuan_id HARUS diset ke satuan terkecil produk
                    // agar StokMasuk::prosesSelesai() tidak mengonversi ulang (mengalikan jumlah_per_paket
                    // dua kali untuk produk multi-satuan).
                    $stokMasuk = StokMasuk::create([
                        'produk_id' => $produk->id,
                        'jumlah' => $penyesuaian->selisih,
                        'satuan_id' => $produk->satuan_terkecil_id,
                        'harga_beli' => $produk->harga_beli ?? 0,
                        'tanggal_masuk' => $penyesuaian->tanggal_penyesuaian,
                        'keterangan' => 'Penyesuaian stok opname (kelebihan) - ' . ($penyesuaian->keterangan ?? ''),
                        'user_id' => $penyesuaian->user_id,
                    ]);

                    Log::info('Stok masuk dari penyesuaian opname', [
                        'penyesuaian_id' => $penyesuaian->id,
                        'stok_masuk_id' => $stokMasuk->id,
                        'jumlah' => $penyesuaian->selisih,
                        'produk' => $produk->nama_produk,
                        'stok_setelah' => $produk->fresh()->stok,
                    ]);
                }
                // Jika ada kekurangan stok (selisih < 0)
                elseif ($penyesuaian->selisih < 0) {
                    $jumlahKurang = abs($penyesuaian->selisih);

                    // Buat StokKeluar - Model StokKeluar akan handle FIFO (berbasis sisa_terkecil),
                    // decrement stok, dan pengeluaran otomatis. `jumlahKurang` sudah satuan terkecil.
                    $stokKeluar = StokKeluar::create([
                        'produk_id' => $produk->id,
                        'jumlah' => $jumlahKurang,
                        'kategori_keluar' => 'Penyesuaian',
                        'tanggal_keluar' => $penyesuaian->tanggal_penyesuaian,
                        'keterangan' => $penyesuaian->keterangan ?: 'Penyesuaian stok opname (kekurangan/kehilangan)',
                        'stok_masuk_id' => null, // FIFO otomatis
                    ]);

                    // Simpan referensi ke stok keluar
                    $penyesuaian->stok_keluar_id = $stokKeluar->id;
                    $penyesuaian->saveQuietly(); // Save tanpa trigger event lagi

                    Log::info('Stok keluar dari penyesuaian opname', [
                        'penyesuaian_id' => $penyesuaian->id,
                        'stok_keluar_id' => $stokKeluar->id,
                        'jumlah' => $jumlahKurang,
                        'produk' => $produk->nama_produk,
                        'stok_setelah' => $produk->fresh()->stok,
                    ]);
                }

            } catch (\Exception $e) {
                Log::error('Error saat penyesuaian stok opname: ' . $e->getMessage(), [
                    'penyesuaian_id' => $penyesuaian->id ?? null,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                throw $e;
            }
        });

        // Hook saat penyesuaian diupdate
        static::updating(function ($penyesuaian) {
            // Hanya izinkan update keterangan
            $allowedFields = ['keterangan', 'updated_at'];
            $dirtyFields = array_keys($penyesuaian->getDirty());

            $notAllowedFields = array_diff($dirtyFields, $allowedFields);

            if (!empty($notAllowedFields)) {
                $fieldNames = implode(', ', $notAllowedFields);
                throw new \Exception("Tidak dapat mengubah field: {$fieldNames}. Hanya keterangan yang dapat diubah. Buat penyesuaian baru jika perlu koreksi stok.");
            }
        });

        // Hook saat penyesuaian dihapus (soft delete)
        static::deleting(function ($penyesuaian) {
            // Log penghapusan
            Log::warning('Penyesuaian stok dihapus', [
                'id' => $penyesuaian->id,
                'produk' => $penyesuaian->produk->nama_produk,
                'selisih' => $penyesuaian->selisih,
                'user' => Auth::user()?->name,
            ]);
        });
    }

    // Accessor untuk status selisih
    public function getStatusSelisihAttribute(): string
    {
        if ($this->selisih > 0) {
            return 'kelebihan';
        } elseif ($this->selisih < 0) {
            return 'kekurangan';
        }
        return 'sesuai';
    }

    // Scope untuk filter
    public function scopeKelebihan($query)
    {
        return $query->where('selisih', '>', 0);
    }

    public function scopeKekurangan($query)
    {
        return $query->where('selisih', '<', 0);
    }

    public function scopeSesuai($query)
    {
        return $query->where('selisih', '=', 0);
    }

    public function scopeBulanIni($query)
    {
        return $query->whereMonth('tanggal_penyesuaian', now()->month)
                     ->whereYear('tanggal_penyesuaian', now()->year);
    }
}
