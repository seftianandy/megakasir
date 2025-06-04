<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TransaksiExport implements FromCollection, WithHeadings
{
    public function __construct(public $data) {}

    public function collection()
    {
        return collect($this->data);
    }

    public function headings(): array
    {
        return ['Nota', 'Kasir', 'Item', 'Harga', 'Jumlah', 'Subtotal', 'Total', 'Tanggal'];
    }
}

