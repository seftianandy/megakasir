<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Document</title>
</head>
<body>
    <button onclick="cetakStruk()">Cetak</button>
    <script type="text/javascript" src="/js/qz-tray/qz-tray.js"></script>
    <script>
        function cetakStruk() {
            const struk = [
                { type: 'raw', format: 'plain', data: '===========================\n' },
                { type: 'raw', format: 'plain', data: 'TOKO MAJU JAYA\n' },
                { type: 'raw', format: 'plain', data: 'Jl. Contoh No.123\n' },
                { type: 'raw', format: 'plain', data: 'Telp: 08123456789\n' },
                { type: 'raw', format: 'plain', data: '---------------------------\n' },
                { type: 'raw', format: 'plain', data: 'Produk A    2 x 10.000\n' },
                { type: 'raw', format: 'plain', data: 'Produk B    1 x 5.000\n' },
                { type: 'raw', format: 'plain', data: '---------------------------\n' },
                { type: 'raw', format: 'plain', data: 'Total: Rp25.000\n' },
                { type: 'raw', format: 'plain', data: 'Bayar: Rp30.000\n' },
                { type: 'raw', format: 'plain', data: 'Kembali: Rp5.000\n' },
                { type: 'raw', format: 'plain', data: '\n\nTerima Kasih!\n\n\n\n' }
            ];

            // Hubungkan ke QZ Tray
            qz.websocket.connect().then(() => {
                return qz.printers.find("GEZHI"); // pakai printer default
            }).then(printer => {
                const config = qz.configs.create(printer); // Konfigurasi printer
                return qz.print(config, struk);
            }).then(() => {
                console.log("Cetak berhasil!");
            }).catch(err => {
                console.error("Gagal mencetak:", err);
            });
        }
    </script>
</body>
</html>
