<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * Menyusun tabel perbandingan side-by-side beberapa formulasi (R-09).
 * Formulasi pertama menjadi acuan (baseline) untuk menghitung selisih.
 */
class PerbandinganService
{
    public function susun(Collection $formulasi): array
    {
        $formulasi = $formulasi->values();
        $base = $formulasi->first();

        // Union bahan
        $bahan = [];
        foreach ($formulasi as $i => $f) {
            foreach ($f->hasil['komposisi'] as $r) {
                if ($r['persen'] <= 0) {
                    continue;
                }
                $bahan[$r['bahan_id']] ??= ['nama' => $r['nama'], 'kode' => $r['kode'], 'nilai' => []];
                $bahan[$r['bahan_id']]['nilai'][$i] = $r['persen'];
            }
        }
        uasort($bahan, fn ($a, $b) => max($b['nilai']) <=> max($a['nilai']));

        // Union nutrisi (urut sesuai baseline)
        $nutrisi = [];
        foreach ($formulasi as $i => $f) {
            foreach ($f->hasil['nutrisi'] as $kode => $n) {
                $nutrisi[$kode] ??= ['nama' => $n['nama'], 'satuan' => $n['satuan'], 'nilai' => [], 'status' => [], 'min' => [], 'max' => []];
                $nutrisi[$kode]['nilai'][$i] = $n['nilai'];
                $nutrisi[$kode]['status'][$i] = $n['status'];
                $nutrisi[$kode]['min'][$i] = $n['min'];
                $nutrisi[$kode]['max'][$i] = $n['max'];
            }
        }

        $biaya = [];
        foreach ($formulasi as $i => $f) {
            $biaya[$i] = [
                'per_kg_af' => $f->biaya_per_kg,
                'per_kg_bk' => $f->biaya_per_kg_bk,
                'total' => $f->total_biaya,
                'selisih' => $f->biaya_per_kg - $base->biaya_per_kg,
                'selisih_persen' => $base->biaya_per_kg > 0 ? ($f->biaya_per_kg - $base->biaya_per_kg) / $base->biaya_per_kg * 100 : null,
            ];
        }
        $termurah = collect($biaya)->sortBy('per_kg_af')->keys()->first();
        $basisSama = $formulasi->pluck('basis')->unique()->count() === 1;
        $faseSama = $formulasi->pluck('fase_id')->unique()->count() === 1;

        return compact('formulasi', 'bahan', 'nutrisi', 'biaya', 'termurah', 'basisSama', 'faseSama');
    }
}
