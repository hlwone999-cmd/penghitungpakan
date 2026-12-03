<?php

namespace App\Exports\Sheets;

use App\Models\Formulasi;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KomposisiSheet implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(private Formulasi $f) {}

    public function title(): string
    {
        return 'Komposisi';
    }

    public function headings(): array
    {
        return ['Kode', 'Bahan', 'Kategori', '% ('.$this->f->basis.')', '% BK', '% As-Fed', 'Berat (kg as-fed)', 'Harga (Rp/kg)', 'Biaya (Rp)', 'Batas min %', 'Batas maks %'];
    }

    public function array(): array
    {
        $rows = [];
        foreach ($this->f->hasil['komposisi'] as $r) {
            if ($r['persen'] <= 0) {
                continue;
            }
            $rows[] = [$r['kode'], $r['nama'], $r['kategori'], $r['persen'], $r['persen_bk'], $r['persen_af'], $r['berat'], $r['harga'], $r['biaya'], $r['min'], $r['max']];
        }
        $h = $this->f->hasil;
        $rows[] = ['', 'TOTAL', '', $h['total_persen'], 100, 100, $h['total_berat'], '', $h['total_biaya'], '', ''];

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('D:I')->getNumberFormat()->setFormatCode('#,##0.0000');

        return [1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']]], $sheet->getHighestRow() => ['font' => ['bold' => true]]];
    }
}
