<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;

class ReferensiSheet implements FromArray, WithColumnWidths, WithTitle
{
    public function __construct(private array $referensi) {}

    public function title(): string
    {
        return 'Referensi';
    }

    public function array(): array
    {
        $rows = [['Kode', 'Sitasi']];
        foreach ($this->referensi as $k => $s) {
            $rows[] = [$k, $s];
        }

        return $rows;
    }

    public function columnWidths(): array
    {
        return ['A' => 18, 'B' => 120];
    }
}
