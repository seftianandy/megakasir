<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Alert Info --}}
        <x-filament::section>
            <x-slot name="heading">
                📚 Petunjuk Penggunaan
            </x-slot>

            <div class="prose dark:prose-invert max-w-none">
                <p><strong>Opening Balance (Saldo Awal)</strong> adalah titik awal pencatatan akuntansi sistem baru.</p>

                <p><strong>Cara menggunakan:</strong></p>
                <ol>
                    <li>Tentukan <strong>Tanggal Cut-off</strong> (biasanya 1 Januari tahun berjalan)</li>
                    <li>Klik tombol <strong>"Hitung Otomatis"</strong> untuk menghitung dari data historis, ATAU</li>
                    <li>Input manual saldo awal setiap komponen aktiva dan passiva</li>
                    <li>Pastikan <strong>Status Neraca = BALANCE</strong> (Aktiva = Passiva)</li>
                    <li>Klik <strong>"Simpan"</strong></li>
                </ol>

                <p class="text-sm text-gray-600 dark:text-gray-400">
                    💡 <strong>Tips:</strong> Jika sistem baru menggantikan sistem lama, gunakan fitur "Hitung Otomatis" untuk menghitung saldo awal dari data historis.
                </p>
            </div>
        </x-filament::section>

        {{-- Form --}}
        <form wire:submit="submit">
            {{ $this->form }}

            {{-- <x-filament::form.actions
                :actions="$this->getCachedFormActions()"
                alignment="right"
            /> --}}
        </form>
    </div>
</x-filament-panels::page>
