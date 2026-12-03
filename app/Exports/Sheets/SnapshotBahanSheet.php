<?php

namespace App\Exports\Sheets;

use App\Models\Formulasi;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Data nutrisi bahan & kebutuhan saat formulasi dibuat (snapshot) agar dapat direproduksi. */
class SnapshotBahanSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    public function __construct(private Formulasi $f) {}

    public function title(): string
    {
        return 'Snapshot Data';
    }

    public function array(): array
    {
        $s = $this->f->snapshot_data;
        $kode = array_keys($s['nutrisi']);
        $rows = [['Snapshot dibuat', $s['dibuat_pada']], [], array_merge(['Kode', 'Bahan', 'Basis data', 'Harga Rp/kg', 'Min %', 'Maks %', 'Terverifikasi', 'Sumber'], array_map(fn ($k) => $s['nutrisi'][$k]['nama'].' ('.$s['nutrisi'][$k]['satuan'].')', $kode))];
        foreach ($s['bahan'] as $b) {
            $row = [$b['kode'], $b['nama'], $b['basis'], $b['harga'], $b['min'], $b['max'], $b['terverifikasi'] ? 'Ya' : 'Belum', $b['sumber']];
            foreach ($kode as $k) {
                $row[] = $b['nilai'][$k] ?? 'n/a';
            }
            $rows[] = $row;
        }
        $rows[] = [];
        $rows[] = ['KEBUTUHAN NUTRISI', '', 'Min', 'Maks', 'Sumber', 'Terverifikasi'];
        foreach ($s['kebutuhan'] as $k => $v) {
            $rows[] = [$k, $s['nutrisi'][$k]['nama'] ?? $k, $v['min'], $v['max'], $v['sumber'], $v['terverifikasi'] ? 'Ya' : 'Belum'];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [3 => ['font' => ['bold' => true]]];
    }
}
