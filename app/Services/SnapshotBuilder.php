<?php

namespace App\Services;

use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\Nutrisi;
use Illuminate\Validation\ValidationException;

/**
 * Menyusun "snapshot" data formulasi: kebutuhan nutrisi, nilai nutrisi bahan, harga & batas
 * penggunaan pada saat formulasi dibuat (R-10). Seluruh perhitungan (kalkulator & LP)
 * hanya membaca snapshot ini sehingga hasil selalu dapat direproduksi.
 */
class SnapshotBuilder
{
    public const VERSI = 1;

    /**
     * @param  array<int, array{id:int, harga?:float|null, min?:float|null, max?:float|null}>  $bahanInput
     * @param  array<string, array{min?:float|null, max?:float|null}>|null  $kebutuhanOverride
     */
    public function build(FaseProduksi $fase, array $bahanInput, ?array $kebutuhanOverride = null): array
    {
        $fase->loadMissing('ternak', 'kebutuhan.nutrisi', 'kebutuhan.referensi');
        $ternak = $fase->ternak;
        $jenis = $ternak->jenis_ternak;

        $nutrisi = Nutrisi::urut()->untukJenis($jenis)->get();
        $nutrisiMap = [];
        foreach ($nutrisi as $n) {
            $nutrisiMap[$n->kode] = ['id' => $n->id, 'kode' => $n->kode, 'nama' => $n->nama, 'satuan' => $n->satuan, 'berlaku_untuk' => $n->berlaku_untuk];
        }

        $referensi = [];
        $kebutuhan = [];
        foreach ($fase->kebutuhan as $k) {
            $kode = $k->nutrisi->kode;
            if (! isset($nutrisiMap[$kode])) {
                continue; // kebutuhan lintas spesies diabaikan
            }
            $kebutuhan[$kode] = [
                'min' => $k->min_nilai, 'max' => $k->max_nilai,
                'sumber' => $k->referensi?->kode ?? $k->sumber, 'terverifikasi' => (bool) $k->terverifikasi, 'diubah' => false,
            ];
            if ($k->referensi) {
                $referensi[$k->referensi->kode] = $k->referensi->sitasi();
            }
        }
        foreach ((array) $kebutuhanOverride as $kode => $o) {
            if (! isset($nutrisiMap[$kode])) {
                continue;
            }
            $min = self::angka($o['min'] ?? null);
            $max = self::angka($o['max'] ?? null);
            $lama = $kebutuhan[$kode] ?? ['min' => null, 'max' => null, 'sumber' => 'Input pengguna', 'terverifikasi' => false];
            if ($min === null && $max === null) {
                unset($kebutuhan[$kode]);

                continue;
            }
            if ($min !== $lama['min'] || $max !== $lama['max']) {
                $kebutuhan[$kode] = ['min' => $min, 'max' => $max, 'sumber' => $lama['sumber'].' (diubah pengguna)', 'terverifikasi' => false, 'diubah' => true];
            }
        }
        // urutkan sesuai urutan nutrisi
        $kebutuhan = array_intersect_key(array_replace(array_fill_keys(array_keys($nutrisiMap), null), $kebutuhan), $kebutuhan);

        $ids = array_map(fn ($b) => (int) $b['id'], $bahanInput);
        $models = BahanPakan::with('kategori', 'referensi', 'komposisi.nutrisi', 'komposisi.referensi')->whereIn('id', $ids)->get()->keyBy('id');
        $bahan = [];
        $errors = [];
        foreach ($bahanInput as $in) {
            $b = $models[(int) $in['id']] ?? null;
            if (! $b) {
                continue;
            }
            if ($b->peruntukan !== 'semua' && $b->peruntukan !== $jenis) {
                $errors[] = "{$b->nama} hanya boleh digunakan untuk ".BahanPakan::PERUNTUKAN[$b->peruntukan].'.';

                continue;
            }
            $nilai = [];
            foreach ($b->komposisi as $k) {
                if (isset($nutrisiMap[$k->nutrisi->kode])) {
                    $nilai[$k->nutrisi->kode] = (float) $k->nilai;
                }
                if ($k->referensi) {
                    $referensi[$k->referensi->kode] = $k->referensi->sitasi();
                }
            }
            if (empty($nilai[Nutrisi::KODE_BK])) {
                $errors[] = "{$b->nama} belum memiliki data Bahan Kering (BK) sehingga tidak dapat dikonversi antar basis.";

                continue;
            }
            if ($b->referensi) {
                $referensi[$b->referensi->kode] = $b->referensi->sitasi();
            }
            $harga = self::angka($in['harga'] ?? null) ?? (float) $b->harga;
            $min = self::angka($in['min'] ?? null);
            $max = self::angka($in['max'] ?? null);
            $bahan[] = [
                'id' => $b->id, 'kode' => $b->kode, 'nama' => $b->nama, 'kategori' => $b->kategori?->nama,
                'basis' => $b->basis, 'harga' => round($harga, 4),
                'min' => $min, 'max' => $max,
                'terverifikasi' => (bool) $b->terverifikasi,
                'sumber' => $b->referensi?->kode ?? $b->sumber,
                'nilai' => $nilai,
            ];
        }
        if ($errors) {
            throw ValidationException::withMessages(['bahan' => $errors]);
        }

        ksort($referensi);

        return [
            'versi' => self::VERSI,
            'dibuat_pada' => now()->toIso8601String(),
            'ternak' => ['id' => $ternak->id, 'nama' => $ternak->nama, 'jenis_ternak' => $jenis, 'spesies' => $ternak->spesies],
            'fase' => ['id' => $fase->id, 'nama' => $fase->nama_fase, 'basis' => $fase->basis, 'asumsi' => $fase->asumsi],
            'basis' => $fase->basis,
            'nutrisi' => $nutrisiMap,
            'kebutuhan' => $kebutuhan,
            'bahan' => $bahan,
            'referensi' => $referensi,
        ];
    }

    public static function angka(mixed $v): ?float
    {
        if ($v === null || $v === '' || ! is_numeric($v)) {
            return null;
        }

        return (float) $v;
    }
}
