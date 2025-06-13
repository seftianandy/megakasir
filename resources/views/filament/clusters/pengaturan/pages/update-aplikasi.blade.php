<x-filament-panels::page>

<div class="space-y-6">
    <div class="p-4 bg-white shadow rounded-lg dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-lg font-bold mb-2">Update Aplikasi</h2>
        <div class="text-gray-700 text-sm mb-4">
            <strong>Sistem Operasi:</strong> {{ $osName }}
        </div>
        <p>Versi aplikasi terbaru atau perbaikan bug akan diperbaharui. Untuk melakukan update aplikasi silahkan konfirmasi terlebih dahulu kepada developer.</p>
        <p>Tekan tombol di bawah untuk melakukan update aplikasi, dan setelah berhasil update silahkan untuk merefresh halaman.</p>
        <br>
        <x-filament::button wire:click="runUpdateApp" class="mt-4 font-normal">
            Update Aplikasi
        </x-filament::button>
        <div class="mt-6 p-4 text-white text-sm font-mono rounded-lg overflow-auto max-h-64" style="background-color: rgb(50, 50, 50)" wire:poll.500ms="$refresh">
            <div class="text-gray-300 font-bold mb-2">Log Update:</div>
            <pre class="whitespace-pre-wrap">{{ $updateLog }}</pre>
        </div>
    </div>

    <div class="p-6 bg-white shadow rounded-xl dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-lg font-bold text-gray-800 mb-4">Riwayat Update</h2>
        <div class="overflow-x-auto">
            <ul class="list-none space-y-4">
                <li>
                    <div class="font-bold text-gray-700"># Rilis Update Aplikasi 1.2.0</div>
                    <small class="text-gray-500">(13 Juni 2025)</small>
                    <ul class="list-disc list-inside pl-5 mt-1 space-y-2 text-gray-800">
                        <li>
                            Penambahan modul <strong>Log Perubahan Harga</strong> untuk melacak perubahan harga produk.
                        </li>
                        <li>
                            Penambahan fitur edit pada mutasi stok masuk dan keluar yang terhubung dengan pengeluaran.
                        </li>
                        <li>
                            Perbaikan widget stok produk yang memperhitungkan produk dengan kategori jasa.
                        </li>
                    </ul>
                </li>
                <li>
                    <div class="font-bold text-gray-700"># Rilis Update Aplikasi 1.1.0</div>
                    <small class="text-gray-500">(8 Juni 2025)</small>
                    <ul class="list-disc list-inside pl-5 mt-1 space-y-2 text-gray-800">
                        <li>
                            Instalasi layanan API untuk client-side Kasir App.
                        </li>
                    </ul>
                </li>
                <li>
                    <div class="font-bold text-gray-700"># Rilis Update Aplikasi 1.0.0</div>
                    <small class="text-gray-500">(1 Juni 2025)</small>
                    <ul class="list-disc list-inside pl-5 mt-1 space-y-2 text-gray-800">
                        <li>
                            Aplikasi kasir versi 1.0.0 dirilis dengan fitur dasar untuk transaksi penjualan, manajemen produk, dan laporan penjualan.
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</div>

</x-filament-panels::page>
