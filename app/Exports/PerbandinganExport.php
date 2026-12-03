<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class PerbandinganExport implements FromArray, ShouldAutoSize, WithTitle
{
    public function __construct(private array $data) {}

    public function title(): string
    {
        return 'Perbandingan';
    }

    public function array(): array
    {
        $d = $this->data;
        $head = array_merge([''], $d['formulasi']->map(fn ($f) => $f->kode.' ('.$f->metode.')')->all());
        $rows = [['PERBANDINGAN FORMULASI — dicetak '.now()->format('d/m/Y H:i')], [], $head];
        $rows[] = array_merge(['Nama'], $d['formulasi']->pluck('nama')->all());
        $rows[] = array_merge(['Fase'], $d['formulasi']->map(fn ($f) => $f->ternak->nama.' – '.$f->fase->nama_fase)->all());
        $rows[] = array_merge(['Status'], $d['formulasi']->map(fn ($f) => $f->statusLabel())->all());
        $rows[] = [];
        $rows[] = ['KOMPOSISI (%)'];
        foreach ($d['bahan'] as $b) {
            $rows[] = array_merge([$b['nama']], $d['formulasi']->keys()->map(fn ($i) => $b['nilai'][$i] ?? 0)->all());
        }
        $rows[] = [];
        $rows[] = ['NUTRISI'];
        foreach ($d['nutrisi'] as $n) {
            $rows[] = array_merge([$n['nama'].' ('.$n['satuan'].')'], $d['formulasi']->keys()->map(fn ($i) => $n['nilai'][$i] ?? null)->all());
        }
        $rows[] = [];
        $rows[] = ['BIAYA'];
        $rows[] = array_merge(['Biaya/kg as-fed (Rp)'], array_column($d['biaya'], 'per_kg_af'));
        $rows[] = array_merge(['Biaya/kg BK (Rp)'], array_column($d['biaya'], 'per_kg_bk'));
        $rows[] = array_merge(['Selisih thd acuan (Rp/kg)'], array_column($d['biaya'], 'selisih'));
        $rows[] = array_merge(['Selisih thd acuan (%)'], array_map(fn ($x) => $x === null ? null : round($x, 2), array_column($d['biaya'], 'selisih_persen')));

        return $rows;
    }
}
