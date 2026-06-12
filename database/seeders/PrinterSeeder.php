<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\PengaturanPrinter;

class PrinterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Hanya contoh, sesuaikan dengan nama printer yang ada di sistem Anda
        $printers = [
            [
                'nama_printer' => 'POS58',
                'windows_print_connector' => 'POS58',
                'linux_print_connector' => '/dev/usb/lp0',
                'macos_print_connector' => 'GEZHI_micro_printer',
            ],
        ];

        foreach ($printers as $printer) {
            PengaturanPrinter::create($printer);
        }
    }
}
