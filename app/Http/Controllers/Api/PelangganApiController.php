<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Pelanggan;

class PelangganApiController extends Controller
{
    // ============================================
    // INDEX - Get semua pelanggan
    // ============================================
    public function index()
    {
        try {
            // Sama persis dengan muatPelanggans() di Kasir.php:
            // Pelanggan::orderByRaw('id = 1 desc, id')->get()
            $pelanggans = Pelanggan::orderByRaw('id = 1 desc, id')
                ->get()
                ->map(fn ($p) => $this->formatPelanggan($p));

            return response()->json([
                'success' => true,
                'data'    => $pelanggans,
            ]);

        } catch (\Exception $e) {
            Log::error('index pelanggan error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // SHOW - Get detail pelanggan
    // ============================================
    public function show($id)
    {
        try {
            $pelanggan = Pelanggan::findOrFail($id);

            return response()->json([
                'success' => true,
                'data'    => $this->formatPelanggan($pelanggan),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Pelanggan tidak ditemukan',
            ], 404);
        }
    }

    // ============================================
    // STORE - Tambah pelanggan baru
    // ============================================
    public function store(Request $request)
    {
        $request->validate([
            'nama'    => 'required|string|max:255',
            'telepon' => 'nullable|string|max:20',
            'alamat'  => 'nullable|string',
        ]);

        try {
            $pelanggan = Pelanggan::create([
                'nama'    => $request->nama,
                'telepon' => $request->telepon ?? '',
                'alamat'  => $request->alamat ?? '',
            ]);

            return response()->json([
                'success' => true,
                'data'    => $this->formatPelanggan($pelanggan),
                'message' => 'Pelanggan baru berhasil ditambahkan',
            ], 201);

        } catch (\Exception $e) {
            Log::error('store pelanggan error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // UPDATE - Edit pelanggan
    // ============================================
    public function update(Request $request, $id)
    {
        $request->validate([
            'nama'    => 'required|string|max:255',
            'telepon' => 'nullable|string|max:20',
            'alamat'  => 'nullable|string',
        ]);

        try {
            $pelanggan = Pelanggan::findOrFail($id);

            $pelanggan->update([
                'nama'    => $request->nama,
                'telepon' => $request->telepon ?? '',
                'alamat'  => $request->alamat ?? '',
            ]);

            return response()->json([
                'success' => true,
                'data'    => $this->formatPelanggan($pelanggan),
                'message' => 'Data pelanggan berhasil diperbarui',
            ]);

        } catch (\Exception $e) {
            Log::error('update pelanggan error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // DESTROY - Hapus pelanggan
    // ============================================
    public function destroy($id)
    {
        try {
            // Jangan hapus pelanggan umum (id = 1)
            if ($id == 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pelanggan umum tidak dapat dihapus',
                ], 403);
            }

            Pelanggan::findOrFail($id)->delete();

            return response()->json([
                'success' => true,
                'data'    => null,
                'message' => 'Pelanggan berhasil dihapus',
            ]);

        } catch (\Exception $e) {
            Log::error('destroy pelanggan error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // HELPER: Format data pelanggan
    // ============================================
    private function formatPelanggan(Pelanggan $p): array
    {
        return [
            'id'      => $p->id,
            'nama'    => $p->nama,
            'telepon' => $p->telepon ?? '',
            'alamat'  => $p->alamat ?? '',
        ];
    }
}
