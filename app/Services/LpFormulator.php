<?php

namespace App\Services;

use App\Models\Nutrisi;
use App\Services\LP\LpModel;
use App\Services\LP\LpResult;
use App\Services\LP\LpSolverInterface;
use App\Services\LP\SolverFactory;

/**
 * Mesin Linear Programming untuk formulasi ransum biaya minimum (R-05a, R-06).
 *
 * Variabel keputusan : x_i = persentase bahan i dalam ransum (basis formulasi)
 * Fungsi objektif    : min Z = Σ (h_i / 100) · x_i      (h_i = harga Rp/kg pada basis formulasi)
 * Kendala            : Σ x_i = 100
 *                      Σ n_ij · x_i ≥ 100 · Min_j      (kebutuhan minimum nutrisi j)
 *                      Σ n_ij · x_i ≤ 100 · Maks_j     (kebutuhan maksimum nutrisi j)
 *                      Min_i ≤ x_i ≤ Maks_i            (batas penggunaan bahan)
 *
 * Khusus kadar BK pada formulasi basis DM, kendala dilinearkan:
 *   BK_ransum ≥ L  ⇔  Σ x_i (L/BK_i − 1) ≤ 0
 */
class LpFormulator
{
    public function __construct(private ?LpSolverInterface $solver = null, private ?NutritionCalculator $calc = null)
    {
        $this->solver ??= SolverFactory::make();
        $this->calc ??= new NutritionCalculator;
    }

    public static function var(int $bahanId): string
    {
        return 'x'.$bahanId;
    }

    public function buildModel(array $snapshot): LpModel
    {
        $basis = $snapshot['basis'];
        $model = new LpModel;
        $sum = [];
        foreach ($snapshot['bahan'] as $b) {
            $bk = $b['nilai'][Nutrisi::KODE_BK];
            $lo = max(0.0, (float) ($b['min'] ?? 0));
            $hi = $b['max'] !== null ? min(100.0, (float) $b['max']) : 100.0;
            $model->addVariable(self::var($b['id']), $lo, $hi, BasisConverter::hargaPadaBasis($b['harga'], $basis, $bk) / 100);
            $sum[self::var($b['id'])] = 1.0;
        }
        $model->addConstraint('TOTAL', $sum, '=', 100.0);

        foreach ($snapshot['kebutuhan'] as $kode => $k) {
            foreach (['min' => '>=', 'max' => '<='] as $jenis => $op) {
                if ($k[$jenis] === null) {
                    continue;
                }
                $batas = (float) $k[$jenis];
                $coefs = [];
                if ($kode === Nutrisi::KODE_BK && $basis === 'DM') {
                    foreach ($snapshot['bahan'] as $b) {
                        $coefs[self::var($b['id'])] = $batas / $b['nilai'][Nutrisi::KODE_BK] - 1;
                    }
                    $model->addConstraint($kode.'_'.$jenis, $coefs, $jenis === 'min' ? '<=' : '>=', 0.0);

                    continue;
                }
                foreach ($snapshot['bahan'] as $b) {
                    $v = $b['nilai'][$kode] ?? null;
                    $coefs[self::var($b['id'])] = $v === null ? 0.0
                        : BasisConverter::konversi($v, $b['basis'], $basis, $b['nilai'][Nutrisi::KODE_BK], $kode);
                }
                $model->addConstraint($kode.'_'.$jenis, $coefs, $op, 100 * $batas);
            }
        }

        return $model;
    }

    /**
     * Menjalankan optimasi. Bila infeasible, dijalankan model elastis untuk
     * mengidentifikasi kendala yang tidak dapat dipenuhi dan solusi terdekat.
     */
    public function optimasi(array $snapshot, float $totalBerat = 100.0): array
    {
        $model = $this->buildModel($snapshot);
        $diagnosis = $this->cekBatasBahan($snapshot);
        $result = $diagnosis ? new LpResult(LpResult::INFEASIBLE, solver: $this->solver->name(), message: 'Batas penggunaan bahan tidak konsisten.')
            : $this->solver->solve($model);

        $komposisi = [];
        $terdekat = null;
        if ($result->isOptimal()) {
            foreach ($snapshot['bahan'] as $b) {
                $komposisi[$b['id']] = round(max(0.0, $result->values[self::var($b['id'])] ?? 0.0), 6);
            }
            $komposisi = $this->rapikanTotal($komposisi);
        } elseif ($result->status === LpResult::INFEASIBLE && ! $diagnosis) {
            [$diagnosis, $terdekat] = $this->diagnosa($snapshot);
        }

        $hasil = $komposisi ? $this->calc->hitung($snapshot, $komposisi, $totalBerat) : null;
        $hasilTerdekat = $terdekat ? $this->calc->hitung($snapshot, $terdekat, $totalBerat) : null;

        return [
            'status' => $result->status,
            'pesan' => $result->message,
            'solver' => $result->solver,
            'durasi_ms' => round($result->durationMs, 2),
            'objektif' => $result->objective !== null ? round($result->objective, 4) : null,
            'komposisi' => $komposisi,
            'hasil' => $hasil,
            'diagnosis' => $diagnosis,
            'komposisi_terdekat' => $terdekat,
            'hasil_terdekat' => $hasilTerdekat,
            'model_lp' => $model->toLpFormat(),
            'jumlah_variabel' => count($model->variables),
            'jumlah_kendala' => count($model->constraints),
        ];
    }

    /** Pastikan Σ = 100 tepat setelah pembulatan (selisih dibebankan ke bahan terbesar yang masih dalam batas). */
    private function rapikanTotal(array $komposisi): array
    {
        $selisih = 100 - array_sum($komposisi);
        if (abs($selisih) > 1e-9 && abs($selisih) < 1e-3) {
            arsort($komposisi);
            $k = array_key_first($komposisi);
            $komposisi[$k] = round($komposisi[$k] + $selisih, 6);
        }

        return $komposisi;
    }

    private function cekBatasBahan(array $snapshot): ?array
    {
        $sumMin = 0.0;
        $sumMax = 0.0;
        $masalah = [];
        foreach ($snapshot['bahan'] as $b) {
            $lo = (float) ($b['min'] ?? 0);
            $hi = $b['max'] !== null ? (float) $b['max'] : 100.0;
            $sumMin += $lo;
            $sumMax += min($hi, 100);
            if ($lo > $hi + 1e-9) {
                $masalah[] = ['jenis' => 'bahan', 'nama' => $b['nama'], 'pesan' => "Batas minimum ({$lo}%) lebih besar dari batas maksimum ({$hi}%)."];
            }
        }
        if ($sumMin > 100 + 1e-9) {
            $masalah[] = ['jenis' => 'bahan', 'nama' => 'Total batas minimum', 'pesan' => 'Jumlah batas minimum seluruh bahan '.round($sumMin, 4).'% melebihi 100%.'];
        }
        if ($sumMax < 100 - 1e-9) {
            $masalah[] = ['jenis' => 'bahan', 'nama' => 'Total batas maksimum', 'pesan' => 'Jumlah batas maksimum seluruh bahan '.round($sumMax, 4).'% kurang dari 100%.'];
        }

        return $masalah ?: null;
    }

    /**
     * Model elastis: setiap kendala nutrisi diberi variabel deviasi e ≥ 0 yang diminimalkan
     * (dinormalisasi terhadap besar kebutuhan). Deviasi > 0 = kendala yang tidak dapat dipenuhi.
     */
    private function diagnosa(array $snapshot): array
    {
        $base = $this->buildModel($snapshot);
        $model = new LpModel;
        foreach ($base->variables as $n => $v) {
            $model->addVariable($n, $v['lo'], $v['hi'], 0.0);
        }
        $info = [];
        foreach ($base->constraints as $i => $c) {
            if ($c['name'] === 'TOTAL') {
                $model->addConstraint($c['name'], $c['coefs'], $c['op'], $c['rhs']);

                continue;
            }
            $e = 'e'.$i;
            $scale = max(abs($c['rhs']), max(array_map('abs', $c['coefs']) ?: [1]), 1.0);
            $model->addVariable($e, 0.0, null, 1.0 / $scale);
            $coefs = $c['coefs'];
            $coefs[$e] = $c['op'] === '>=' ? 1.0 : -1.0;
            $model->addConstraint($c['name'], $coefs, $c['op'], $c['rhs']);
            $info[$e] = $c['name'];
        }
        $r = $this->solver->solve($model);
        if (! $r->isOptimal()) {
            return [[['jenis' => 'umum', 'nama' => '-', 'pesan' => 'Tidak dapat mendiagnosis kendala (status: '.$r->status.').']], null];
        }

        $komposisi = [];
        foreach ($snapshot['bahan'] as $b) {
            $komposisi[$b['id']] = round(max(0.0, $r->values[self::var($b['id'])] ?? 0), 6);
        }
        $hasil = $this->calc->hitung($snapshot, $komposisi);
        $diag = [];
        foreach ($info as $e => $nama) {
            if (($r->values[$e] ?? 0) <= 1e-7) {
                continue;
            }
            [$kode, $jenis] = explode('_', $nama, 2) + [1 => ''];
            $n = $hasil['nutrisi'][$kode] ?? null;
            $meta = $snapshot['nutrisi'][$kode] ?? ['nama' => $kode, 'satuan' => ''];
            $batas = $snapshot['kebutuhan'][$kode][$jenis] ?? null;
            $diag[] = [
                'jenis' => 'nutrisi', 'kode' => $kode, 'nama' => $meta['nama'], 'batas' => $jenis,
                'kebutuhan' => $batas, 'tercapai' => $n['nilai'] ?? null, 'satuan' => $meta['satuan'],
                'pesan' => sprintf('%s %s %s %s tidak dapat dipenuhi dengan bahan & batas yang dipilih (nilai terdekat yang dapat dicapai: %s).',
                    $meta['nama'], $jenis === 'min' ? 'minimum' : 'maksimum', self::fmt($batas), $meta['satuan'], self::fmt($n['nilai'] ?? 0)),
            ];
        }
        if (! $diag) {
            $diag[] = ['jenis' => 'umum', 'nama' => '-', 'pesan' => 'Kombinasi kendala tidak layak secara bersamaan.'];
        }

        return [$diag, $komposisi];
    }

    private static function fmt(?float $v): string
    {
        return $v === null ? '-' : rtrim(rtrim(number_format($v, 4, ',', '.'), '0'), ',');
    }
}
