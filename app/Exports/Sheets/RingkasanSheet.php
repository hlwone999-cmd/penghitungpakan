<?php

namespace App\Exports\Sheets;

use App\Models\Formulasi;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RingkasanSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    public function __construct(private Formulasi $f) {}

    public function title(): string
    {
        return 'Ringkasan';
    }

    public function array(): array
    {
        $f = $this->f;
        $h = $f->hasil;
        $rows = [
            ['LAPORAN FORMULASI RANSUM — FeedFormulation'],
            [],
            ['Kode', $f->kode],
            ['Nama', $f->nama],
            ['Ternak', $f->ternak->nama.' ('.$f->ternak->jenisLabel().')'],
            ['Fase produksi', $f->fase->nama_fase.($f->fase->asumsi ? ' — '.$f->fase->asumsi : '')],
            ['Metode', $f->metodeLabel()],
            ['Solver', $f->solver],
            ['Status', $f->statusLabel()],
            ['Basis formulasi', $f->basis === 'DM' ? 'Bahan Kering (DM)' : 'As-Fed (AF)'],
            ['Disusun oleh', $f->user->name],
            ['Tanggal formulasi', $f->created_at->format('d/m/Y H:i')],
            ['Dicetak', now()->format('d/m/Y H:i:s')],
            [],
            ['Total berat campuran (kg as-fed)', $f->total_berat],
            ['Bahan kering ransum (%)', $h['bk_ransum']],
            ['Biaya per kg as-fed (Rp)', $h['biaya_per_kg_af']],
            ['Biaya per kg BK (Rp)', $h['biaya_per_kg_bk']],
            ['Total biaya (Rp)', $h['total_biaya']],
            [],
            ['Catatan', $f->catatan],
            [],
            ['Peringatan'],
        ];
        foreach ($h['peringatan'] as $p) {
            $rows[] = ['•', $p];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true, 'size' => 14]], 'A' => ['font' => ['bold' => true]]];
    }
}
