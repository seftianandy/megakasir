<script>
    // ============================================
    // BLUETOOTH PRINTER - Direct Click Handler
    // ============================================
    class BluetoothPrinterTest {
        constructor() {
            this.device = null;
            this.server = null;
            this.characteristic = null;
            this.serviceUUID = '000018f0-0000-1000-8000-00805f9b34fb';
            this.characteristicUUID = '00002af1-0000-1000-8000-00805f9b34fb';
        }

        async connect() {
            try {
                // Jika sudah terkoneksi, gunakan koneksi yang ada
                if (this.device && this.device.gatt.connected && this.characteristic) {
                    console.log('Reusing existing connection:', this.device.name);
                    return true;
                }

                console.log('Requesting Bluetooth device...');
                this.device = await navigator.bluetooth.requestDevice({
                    acceptAllDevices: true,
                    optionalServices: [this.serviceUUID]
                });

                console.log('Connecting to GATT server...');
                this.server = await this.device.gatt.connect();

                console.log('Getting primary service...');
                const service = await this.server.getPrimaryService(this.serviceUUID);

                console.log('Getting characteristic...');
                this.characteristic = await service.getCharacteristic(this.characteristicUUID);

                console.log('✅ Bluetooth printer connected:', this.device.name);
                return true;
            } catch (error) {
                console.error('Bluetooth connection error:', error);

                // Coba UUID alternatif jika service tidak ditemukan
                if (error.message && error.message.includes('No Services matching')) {
                    console.log('Trying alternative UUID...');
                    try {
                        const altServiceUUID = '0000ff00-0000-1000-8000-00805f9b34fb';
                        const altCharUUID = '0000ff02-0000-1000-8000-00805f9b34fb';

                        this.device = await navigator.bluetooth.requestDevice({
                            acceptAllDevices: true,
                            optionalServices: [altServiceUUID]
                        });

                        this.server = await this.device.gatt.connect();
                        const service = await this.server.getPrimaryService(altServiceUUID);
                        this.characteristic = await service.getCharacteristic(altCharUUID);

                        console.log('✅ Connected with alt UUID:', this.device.name);
                        return true;
                    } catch (altError) {
                        throw altError;
                    }
                }
                throw error;
            }
        }

        async sendData(data) {
            if (!this.characteristic) throw new Error('Printer belum terkoneksi');

            const CHUNK_SIZE = 100;
            for (let i = 0; i < data.length; i += CHUNK_SIZE) {
                const chunk = data.slice(i, i + CHUNK_SIZE);
                await this.characteristic.writeValueWithoutResponse(chunk);
                await new Promise(resolve => setTimeout(resolve, 50));
            }
        }

        encodeText(text) {
            return new TextEncoder().encode(text);
        }

        concatArrays(...arrays) {
            const totalLength = arrays.reduce((sum, arr) => sum + arr.length, 0);
            const result = new Uint8Array(totalLength);
            let offset = 0;
            for (const arr of arrays) {
                result.set(arr, offset);
                offset += arr.length;
            }
            return result;
        }

        async testPrint() {
            const connected = await this.connect();
            if (!connected) throw new Error('Gagal koneksi Bluetooth');

            const ESC = 0x1B;
            const GS = 0x1D;

            const testData = this.concatArrays(
                new Uint8Array([ESC, 0x40]),             // Init
                new Uint8Array([ESC, 0x61, 0x01]),       // Center
                new Uint8Array([ESC, 0x45, 0x01]),       // Bold ON
                this.encodeText('=== TEST PRINT ===\n'),
                new Uint8Array([ESC, 0x45, 0x00]),       // Bold OFF
                this.encodeText('Bluetooth Printer OK\n'),
                this.encodeText(new Date().toLocaleString('id-ID') + '\n'),
                this.encodeText('Printer: ' + (this.device?.name || 'Unknown') + '\n'),
                new Uint8Array([ESC, 0x64, 0x30]),       // Feed 30 lines
                new Uint8Array([GS, 0x56, 0x00])         // Cut
            );

            await this.sendData(testData);
        }
    }

    // Inisialisasi instance global
    window.bluetoothPrinterTest = new BluetoothPrinterTest();

    // ============================================
    // Handler yang dipanggil LANGSUNG dari onclick
    // (mempertahankan user activation context)
    // ============================================
    window.handleBluetoothTestPrint = async function() {
        // Cek apakah browser mendukung Web Bluetooth
        if (!navigator.bluetooth) {
            alert(
                'Browser tidak mendukung Web Bluetooth!\n\n' +
                'Pastikan:\n' +
                '• Gunakan Google Chrome\n' +
                '• Akses via HTTPS atau localhost\n' +
                '• Bluetooth pada perangkat sudah aktif'
            );
            return;
        }

        try {
            console.log('🔵 Starting Bluetooth test print...');
            await window.bluetoothPrinterTest.testPrint();

            console.log('✅ Test print berhasil!');

            // Notifikasi sukses (Filament notification jika tersedia)
            try {
                new FilamentNotification()
                    .title('Test print Bluetooth berhasil!')
                    .icon('heroicon-o-check-circle')
                    .iconColor('success')
                    .send();
            } catch (e) {
                alert('✅ Test print Bluetooth berhasil!');
            }
        } catch (error) {
            console.error('❌ Bluetooth print error:', error);

            // Notifikasi error
            try {
                new FilamentNotification()
                    .title('Gagal test print Bluetooth')
                    .body(error.message)
                    .icon('heroicon-o-x-circle')
                    .iconColor('danger')
                    .send();
            } catch (e) {
                alert(
                    'Gagal test print Bluetooth:\n' + error.message +
                    '\n\nPastikan:\n' +
                    '• Printer Bluetooth sudah menyala\n' +
                    '• Printer dalam jangkauan\n' +
                    '• Gunakan Google Chrome\n' +
                    '• Bluetooth perangkat sudah aktif'
                );
            }
        }
    };

    console.log('🔵 Bluetooth printer script loaded');
</script>