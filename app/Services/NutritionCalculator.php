<?php

namespace App\Services;

use App\Models\Nutrisi;

/**
 * Kalkulator nutrisi & biaya ransum (R-08).
 *
 *   Nutrisi_akhir = Σ (Persentase_bahan_i × Nilai_nutrisi_bahan_i)
 *   Biaya_akhir   = Σ (Persentase_bahan_i × Harga_bahan_i)
 *
 * Persentase dinyatakan pada basis formulasi (DM untuk ruminansia, AF untuk unggas umumnya).
 * Nilai nutrisi bahan dikonversi lebih dahulu ke basis formulasi memakai kadar BK masing-masing.
 * Nilai yang tidak tersedia TIDAK diisi nol pada database; dalam perhitungan dianggap 0 dan
 * diberi peringatan "data tidak lengkap" agar pengguna sadar hasilnya merupakan estimasi bawah.
 */
class NutritionCalculator
{
    public const TOL = 1e-6;

    /** Toleransi numerik relatif (mis. 2350 kkal → 0,00235). */
    public static function tol(float $batas): float
    {
        return self::TOL * max(1.0, abs($batas));
    }

    /**
     * @param  array<int|string, float>  $komposisi  bahan_id => persen (basis formulasi)
     */
    public function hitung(array $snapshot, array $komposisi, float $totalBerat = 100.0): array
    {
        $basis = $snapshot['basis'];
        $p = config('feedformulation.presisi', 4);
        $bahanList = $snapshot['bahan'];
        $total = 0.0;
        foreach ($bahanList as $b) {
            $total += (float) ($komposisi[$b['id']] ?? 0);
        }

        // --- Konversi komposisi DM <-> AF ---
        $sumAfFromDm = 0.0;  // Σ p_i / BK_i (untuk basis DM)
        $sumDmFromAf = 0.0;  // Σ p_i × BK_i (untuk basis AF)
        foreach ($bahanList as $b) {
            $pi = (float) ($komposisi[$b['id']] ?? 0);
            $bk = $b['nilai'][Nutrisi::KODE_BK];
            $sumAfFromDm += $pi / $bk;
            $sumDmFromAf += $pi * $bk;
        }

        $baris = [];
        $biayaBasis = 0.0;
        foreach ($bahanList as $b) {
            $pi = (float) ($komposisi[$b['id']] ?? 0);
            $bk = $b['nilai'][Nutrisi::KODE_BK];
            if ($basis === 'DM') {
                $pDm = $pi;
                $pAf = $sumAfFromDm > 0 ? ($pi / $bk) / $sumAfFromDm * 100 : 0;
            } else {
                $pAf = $pi;
                $pDm = $sumDmFromAf > 0 ? ($pi * $bk) / $sumDmFromAf * 100 : 0;
            }
            $hargaBasis = BasisConverter::hargaPadaBasis($b['harga'], $basis, $bk);
            $biayaBasis += $pi / 100 * $hargaBasis;
            $baris[] = [
                'bahan_id' => $b['id'], 'kode' => $b['kode'], 'nama' => $b['nama'], 'kategori' => $b['kategori'] ?? null,
                'persen' => round($pi, $p), 'persen_bk' => round($pDm, $p), 'persen_af' => round($pAf, $p),
                'harga' => round($b['harga'], $p), 'harga_basis' => round($hargaBasis, $p),
                'min' => $b['min'], 'max' => $b['max'], '_pAf' => $pAf,
            ];
        }

        // --- BK ransum (as-fed) ---
        if ($total > 0) {
            $bkRansum = $basis === 'DM' ? ($sumAfFromDm > 0 ? $total / $sumAfFromDm : 0) : $sumDmFromAf / $total;
        } else {
            $bkRansum = 0.0;
        }

        // --- Nutrisi ---
        $nutrisi = [];
        $peringatan = [];
        $memenuhi = true;
        foreach ($snapshot['nutrisi'] as $kode => $meta) {
            $nilai = 0.0;
            $tanpaData = [];
            foreach ($bahanList as $b) {
                $pi = (float) ($komposisi[$b['id']] ?? 0);
                if ($kode === Nutrisi::KODE_BK) {
                    continue;
                }
                if (! array_key_exists($kode, $b['nilai'])) {
                    if ($pi > self::TOL) {
                        $tanpaData[] = $b['nama'];
                    }

                    continue;
                }
                $v = BasisConverter::konversi($b['nilai'][$kode], $b['basis'], $basis, $b['nilai'][Nutrisi::KODE_BK], $kode);
                $nilai += $pi / 100 * $v;
            }
            if ($kode === Nutrisi::KODE_BK) {
                $nilai = $bkRansum;
                $nilaiDm = 100.0;
                $nilaiAf = $bkRansum;
            } else {
                $nilaiDm = $basis === 'DM' ? $nilai : ($bkRansum > 0 ? $nilai * 100 / $bkRansum : 0);
                $nilaiAf = $basis === 'AF' ? $nilai : $nilai * $bkRansum / 100;
            }
            $keb = $snapshot['kebutuhan'][$kode] ?? null;
            $min = $keb['min'] ?? null;
            $max = $keb['max'] ?? null;
            $status = null;
            if ($keb) {
                $status = 'ok';
                if ($min !== null && $nilai < $min - self::tol($min)) {
                    $status = 'kurang';
                } elseif ($max !== null && $nilai > $max + self::tol($max)) {
                    $status = 'lebih';
                }
                if ($status !== 'ok') {
                    $memenuhi = false;
                }
            }
            if ($tanpaData && $keb) {
                $peringatan[] = "Data {$meta['nama']} tidak tersedia untuk: ".implode(', ', $tanpaData).' — dianggap 0 dalam perhitungan (nilai akhir merupakan estimasi bawah).';
            }
            $nutrisi[$kode] = [
                'kode' => $kode, 'nama' => $meta['nama'], 'satuan' => $meta['satuan'],
                'nilai' => round($nilai, $p), 'nilai_bk' => round($nilaiDm, $p), 'nilai_af' => round($nilaiAf, $p),
                'min' => $min, 'max' => $max, 'status' => $status,
                // surplus terhadap batas minimum & slack terhadap batas maksimum
                'surplus' => $min !== null ? round($nilai - $min, $p) : null,
                'slack' => $max !== null ? round($max - $nilai, $p) : null,
                'pemenuhan' => $min ? round($nilai / $min * 100, 2) : ($max ? round($nilai / $max * 100, 2) : null),
                'data_lengkap' => empty($tanpaData),
                'bahan_tanpa_data' => $tanpaData,
            ];
        }

        if (abs($total - 100) > 1e-4) {
            $memenuhi = false;
            $peringatan[] = 'Total komposisi '.number_format($total, 4, ',', '.').'% (harus 100%).';
        }
        foreach ($baris as $r) {
            if ($r['persen'] > 0 && $r['min'] !== null && $r['persen'] < $r['min'] - 1e-4) {
                $peringatan[] = "{$r['nama']} di bawah batas minimum penggunaan ({$r['min']}%).";
            }
            if ($r['max'] !== null && $r['persen'] > $r['max'] + 1e-4) {
                $peringatan[] = "{$r['nama']} melebihi batas maksimum penggunaan ({$r['max']}%).";
            }
        }
        $tidakTerverifikasi = array_values(array_map(fn ($b) => $b['nama'], array_filter($bahanList, fn ($b) => empty($b['terverifikasi']) && ($komposisi[$b['id']] ?? 0) > self::TOL)));
        if ($tidakTerverifikasi) {
            $peringatan[] = 'Data nutrisi belum terverifikasi: '.implode(', ', $tidakTerverifikasi).'.';
        }

        // --- Biaya ---
        if ($basis === 'DM') {
            $biayaBk = $total > 0 ? $biayaBasis / ($total / 100) : 0;
            $biayaAf = $biayaBk * $bkRansum / 100;
        } else {
            $biayaAf = $total > 0 ? $biayaBasis / ($total / 100) : 0;
            $biayaBk = $bkRansum > 0 ? $biayaAf * 100 / $bkRansum : 0;
        }
        $totalBiaya = 0.0;
        foreach ($baris as &$r) {
            $berat = $r['_pAf'] / 100 * $totalBerat;
            $r['berat'] = round($berat, $p);
            $r['biaya'] = round($berat * $r['harga'], $p);
            $totalBiaya += $berat * $r['harga'];
            unset($r['_pAf']);
        }
        unset($r);

        return [
            'basis' => $basis,
            'total_persen' => round($total, $p),
            'total_berat' => round($totalBerat, $p),
            'bk_ransum' => round($bkRansum, $p),
            'biaya_per_kg_af' => round($biayaAf, $p),
            'biaya_per_kg_bk' => round($biayaBk, $p),
            'biaya_per_kg' => round($basis === 'DM' ? $biayaBk : $biayaAf, $p),
            'total_biaya' => round($totalBiaya, $p),
            'komposisi' => $baris,
            'nutrisi' => $nutrisi,
            'memenuhi' => $memenuhi,
            'peringatan' => array_values(array_unique($peringatan)),
        ];
    }
}
