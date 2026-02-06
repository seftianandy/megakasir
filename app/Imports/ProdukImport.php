<?php

namespace App\Imports;

use App\Models\Produk;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class ProdukImport implements
    ToModel,
    WithHeadingRow,
    WithValidation,
    WithBatchInserts,
    WithChunkReading,
    SkipsOnError,
    SkipsOnFailure,
    SkipsEmptyRows
{
    use SkipsErrors, SkipsFailures;

    public $successCount = 0;
    public $updatedCount = 0;

    public function prepareForValidation($data, $index)
    {
        // Jika baris dianggap kosong, berikan array kosong agar validasi dilewati
        if ($this->isEmptyRow($data)) {
            return [];
        }

        return $data;
    }

    public function isEmptyRow(array $row): bool
    {
        // Cek apakah kolom utama (nama_produk) kosong
        return !isset($row['nama_produk']) || trim((string)$row['nama_produk']) === '';
    }

    /**
     * Hilangkan petik satu Excel (')
     */
    private function cleanTextFormat($value)
    {
        if (is_string($value) && str_starts_with($value, "'")) {
            return substr($value, 1);
        }

        return $value;
    }

    /**
     * Parse boolean dari berbagai format
     */
    private function parseBoolean($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $value = strtolower(trim((string)$value));

        return in_array($value, ['ya', 'yes', '1', 'true', 'aktif', 'y'], true);
    }

    public function model(array $row)
    {
        // 1. Cek lagi apakah baris kosong (double safety)
        if ($this->isEmptyRow($row)) {
            return null;
        }

        // Skip jika nama produk kosong
        if (empty($row['nama_produk'])) {
            return null;
        }

        // ========================================
        // ✅ BACKWARD COMPATIBLE: Support nama kolom lama & baru
        // ========================================

        // Status Aktif - support multiple column names
        $isActive = $this->parseBoolean(
            $row['status_aktif']           // ← Nama baru (preferred)
            ?? $row['aktif_ya_tidak']      // ← Nama lama (fallback)
            ?? $row['aktif']               // ← Nama alternatif
            ?? 'ya'                        // ← Default
        );

        // Izinkan Kode Diskon - support multiple column names
        $allowKodeDiskon = $this->parseBoolean(
            $row['izinkan_kode_diskon']              // ← Nama baru (preferred)
            ?? $row['izinkan_kode_diskon_ya_tidak']  // ← Nama lama (fallback)
            ?? $row['allow_kode_diskon_ya_tidak']    // ← Nama lama alternatif
            ?? $row['allow_kode_diskon']             // ← Nama alternatif
            ?? 'ya'                                  // ← Default
        );

        // 2. Cari produk existing
        $produk = null;
        if (!empty($row['id'])) {
            $produk = Produk::withTrashed()->find($row['id']);
        }

        // Jika tidak ketemu, cari by kode_produk
        if (!$produk && !empty($row['kode_produk'])) {
            $cleanKode = $this->cleanTextFormat($row['kode_produk']);
            $produk = Produk::withTrashed()->where('kode_produk', $cleanKode)->first();
        }

        // Jika tidak ketemu, cari by barcode
        if (!$produk && !empty($row['barcode'])) {
            $cleanBarcode = $this->cleanTextFormat($row['barcode']);
            $produk = Produk::withTrashed()->where('barcode', $cleanBarcode)->first();
        }

        // Prepare data
        $data = [
            'kode_produk' => $this->cleanTextFormat($row['kode_produk'] ?? null),
            'barcode' => $this->cleanTextFormat($row['barcode'] ?? null),
            'nama_produk' => $row['nama_produk'],
            'kategori_produk_id' => $row['kategori_id'],
            'satuan_produk_id' => $row['satuan_id'],
            'supplier_id' => $row['supplier_id'],
            'harga_beli' => $row['harga_beli_rp'] ?? 0,
            'harga_jual' => $row['harga_jual_rp'] ?? 0,
            'stok_minimal' => $row['stok_minimal'] ?? 0,
            'keterangan' => $row['keterangan'] ?? null,
            'gambar' => $row['gambar'] ?? null,
            'is_active' => $isActive,
            'allow_kode_diskon' => $allowKodeDiskon,
        ];

        // Update existing atau create new
        if ($produk) {
            // Restore jika soft deleted
            if ($produk->trashed()) {
                $produk->restore();
            }

            // Update data
            $produk->update($data);

            $this->updatedCount++;

            return null; // Return null untuk update (tidak create baru)
        }

        // Increment counter untuk create
        $this->successCount++;

        // Create new produk
        return new Produk(array_merge($data, [
            'stok' => 0, // Stok default 0
        ]));
    }

    /**
     * Validation rules
     */
    public function rules(): array
    {
        return [
            // Nama produk tetap required (sebagai indikator baris ini ada isinya)
            'nama_produk' => 'required|string|max:255',

            // Gunakan required_with:nama_produk
            // Artinya: Kolom ini WAJIB diisi HANYA JIKA 'nama_produk' ada isinya.
            // Jika 'nama_produk' kosong (seperti pada baris hantu), rules ini akan di-skip.
            'kategori_id' => 'required_with:nama_produk|exists:kategori_produks,id',
            'satuan_id'   => 'required_with:nama_produk|exists:satuan_produks,id',
            'supplier_id' => 'required_with:nama_produk|exists:suppliers,id',

            'harga_beli_rp' => 'required_with:nama_produk|numeric|min:0',
            'harga_jual_rp' => 'required_with:nama_produk|numeric|min:0',

            'stok_minimal' => 'nullable|integer|min:0',
        ];
    }

    /**
     * Custom validation messages
     */
    public function customValidationMessages(): array
    {
        return [
            'nama_produk.required' => 'Nama produk wajib diisi',
            'nama_produk.max' => 'Nama produk maksimal 255 karakter',
            'kategori_id.required' => 'Kategori ID wajib diisi',
            'kategori_id.exists' => 'Kategori ID tidak ditemukan di database',
            'satuan_id.required' => 'Satuan ID wajib diisi',
            'satuan_id.exists' => 'Satuan ID tidak ditemukan di database',
            'supplier_id.required' => 'Supplier ID wajib diisi',
            'supplier_id.exists' => 'Supplier ID tidak ditemukan di database',
            'harga_beli_rp.required' => 'Harga beli wajib diisi',
            'harga_beli_rp.numeric' => 'Harga beli harus berupa angka',
            'harga_beli_rp.min' => 'Harga beli minimal 0',
            'harga_jual_rp.required' => 'Harga jual wajib diisi',
            'harga_jual_rp.numeric' => 'Harga jual harus berupa angka',
            'harga_jual_rp.min' => 'Harga jual minimal 0',
            'stok_minimal.integer' => 'Stok minimal harus berupa angka bulat',
            'stok_minimal.min' => 'Stok minimal tidak boleh negatif',
        ];
    }

    /**
     * Batch size untuk insert
     */
    public function batchSize(): int
    {
        return 100;
    }

    /**
     * Chunk size untuk reading
     */
    public function chunkSize(): int
    {
        return 100;
    }

    /**
     * Get import statistics
     */
    public function getStats(): array
    {
        return [
            'success' => $this->successCount,
            'updated' => $this->updatedCount,
            'failed' => count($this->failures()),
        ];
    }
}
