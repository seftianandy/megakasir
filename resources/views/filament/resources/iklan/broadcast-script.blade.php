<style>
    .fi-ta-table.iklan-table-busy {
        opacity: 0.5;
        pointer-events: none;
        cursor: wait;
        transition: opacity 0.1s ease;
    }
</style>

<script>
    // ============================================
    // TERAPKAN IKLAN — sinyal ke tab display-pelanggan
    // yang sedang terbuka agar langsung polling ulang
    // ============================================
    window.addEventListener('iklan-diterapkan', function () {
        try {
            const channel = new BroadcastChannel('kasir-display');
            channel.postMessage({ type: 'iklan-updated' });
            channel.close();
        } catch (e) {
            console.error('Gagal menerapkan iklan ke display:', e);
        }
    });

    // ============================================
    // Tabel "sibuk" saat request toggle sedang berjalan.
    //
    // Toggle "Tampilkan" milik Filament diam-diam mengabaikan klik
    // pada baris lain selagi ada request lain yang masih berjalan
    // (tidak ada indikasi visual bawaan). Akibatnya, jika admin
    // mematikan video lalu langsung menyalakan gambar dalam waktu
    // singkat, klik kedua bisa tidak terkirim sama sekali ke server —
    // dan "Terapkan Iklan" akan menerapkan pilihan lama (video).
    //
    // Redupkan + kunci seluruh tabel selama request berlangsung agar
    // klik yang akan diabaikan itu tidak bisa terjadi; setelah reda,
    // admin bisa klik ulang toggle yang dimaksud dengan aman.
    // ============================================
    document.addEventListener('livewire:initialized', function () {
        Livewire.hook('commit', ({ component, commit, respond, succeed, fail }) => {
            const table = document.querySelector('.fi-ta-table');
            if (!table) {
                return;
            }

            table.classList.add('iklan-table-busy');

            succeed(() => table.classList.remove('iklan-table-busy'));
            fail(() => table.classList.remove('iklan-table-busy'));
        });
    });
</script>
