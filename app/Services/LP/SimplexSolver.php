<?php

namespace App\Services\LP;

/**
 * Solver simplex dua-fase murni PHP (aturan Bland, anti-cycling).
 * Dipakai sebagai cadangan bila binary lp_solve tidak tersedia di server,
 * dan sebagai pembanding hasil pada integration test.
 */
class SimplexSolver implements LpSolverInterface
{
    private const EPS = 1e-9;

    private const MAX_ITER = 20000;

    public function name(): string
    {
        return 'simplex-php';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function solve(LpModel $model): LpResult
    {
        $start = microtime(true);
        $names = $model->variableNames();
        $n = count($names);
        $idx = array_flip($names);

        // 1) Substitusi x = lo + y (y >= 0), kumpulkan baris kendala.
        $rows = [];
        foreach ($model->constraints as $c) {
            $a = array_fill(0, $n, 0.0);
            $rhs = $c['rhs'];
            foreach ($c['coefs'] as $v => $coef) {
                if (! isset($idx[$v])) {
                    continue;
                }
                $a[$idx[$v]] += $coef;
                $rhs -= $coef * $model->variables[$v]['lo'];
            }
            $rows[] = [$a, $c['op'], $rhs];
        }
        foreach ($names as $j => $v) {
            $b = $model->variables[$v];
            if ($b['hi'] !== null) {
                $a = array_fill(0, $n, 0.0);
                $a[$j] = 1.0;
                $rows[] = [$a, '<=', $b['hi'] - $b['lo']];
            }
        }

        // 2) Normalisasi: rhs >= 0 dan skala baris (stabilitas numerik).
        foreach ($rows as &$r) {
            [$a, $op, $rhs] = $r;
            $scale = max(array_map('abs', $a)) ?: 1.0;
            $scale = max($scale, 1e-12);
            $a = array_map(fn ($x) => $x / $scale, $a);
            $rhs /= $scale;
            if ($rhs < 0) {
                $a = array_map(fn ($x) => -$x, $a);
                $rhs = -$rhs;
                $op = $op === '>=' ? '<=' : ($op === '<=' ? '>=' : '=');
            }
            $r = [$a, $op, $rhs];
        }
        unset($r);

        $m = count($rows);
        // Kolom: n asli + slack/surplus + artifisial
        $slackCount = count(array_filter($rows, fn ($r) => $r[1] !== '='));
        $artCount = count(array_filter($rows, fn ($r) => $r[1] !== '<='));
        $N = $n + $slackCount + $artCount;
        $T = [];
        $basis = [];
        $isArt = array_fill(0, $N, false);
        $s = $n;
        $art = $n + $slackCount;
        foreach ($rows as $i => [$a, $op, $rhs]) {
            $row = array_merge($a, array_fill(0, $N - $n, 0.0));
            $row[] = $rhs;
            if ($op === '<=') {
                $row[$s] = 1.0;
                $basis[$i] = $s++;
            } elseif ($op === '>=') {
                $row[$s++] = -1.0;
                $row[$art] = 1.0;
                $isArt[$art] = true;
                $basis[$i] = $art++;
            } else {
                $row[$art] = 1.0;
                $isArt[$art] = true;
                $basis[$i] = $art++;
            }
            $T[$i] = $row;
        }

        // Fase 1
        $c1 = array_map(fn ($a) => $a ? 1.0 : 0.0, $isArt);
        $st = $this->iterate($T, $basis, $c1, array_fill(0, $N, true), $N);
        if ($st !== 'optimal') {
            return new LpResult(LpResult::ERROR, solver: $this->name(), message: 'Simplex fase 1 gagal.', durationMs: $this->ms($start));
        }
        $phase1 = 0.0;
        foreach ($basis as $i => $b) {
            $phase1 += $c1[$b] * $T[$i][$N];
        }
        if ($phase1 > 1e-7) {
            return new LpResult(LpResult::INFEASIBLE, solver: $this->name(), message: 'Masalah tidak memiliki solusi layak.', durationMs: $this->ms($start));
        }
        // Keluarkan artifisial dari basis bila mungkin
        foreach ($basis as $i => $b) {
            if (! $isArt[$b]) {
                continue;
            }
            for ($j = 0; $j < $N; $j++) {
                if (! $isArt[$j] && abs($T[$i][$j]) > self::EPS) {
                    $this->pivot($T, $basis, $i, $j, $N);
                    break;
                }
            }
        }

        // Fase 2
        $c2 = array_fill(0, $N, 0.0);
        foreach ($names as $j => $v) {
            $c2[$j] = (float) ($model->objective[$v] ?? 0.0);
        }
        $allowed = array_map(fn ($a) => ! $a, $isArt);
        $st = $this->iterate($T, $basis, $c2, $allowed, $N);
        if ($st === 'unbounded') {
            return new LpResult(LpResult::UNBOUNDED, solver: $this->name(), message: 'Masalah tidak terbatas (unbounded).', durationMs: $this->ms($start));
        }
        if ($st !== 'optimal') {
            return new LpResult(LpResult::ERROR, solver: $this->name(), message: 'Batas iterasi simplex terlampaui.', durationMs: $this->ms($start));
        }

        $y = array_fill(0, $N, 0.0);
        foreach ($basis as $i => $b) {
            $y[$b] = $T[$i][$N];
        }
        $values = [];
        $obj = 0.0;
        foreach ($names as $j => $v) {
            $x = $model->variables[$v]['lo'] + $y[$j];
            if (abs($x) < 1e-11) {
                $x = 0.0;
            }
            $values[$v] = $x;
            $obj += ($model->objective[$v] ?? 0.0) * $x;
        }

        return new LpResult(LpResult::OPTIMAL, $obj, $values, $this->name(), durationMs: $this->ms($start));
    }

    private function iterate(array &$T, array &$basis, array $cost, array $allowed, int $N): string
    {
        $m = count($T);
        for ($iter = 0; $iter < self::MAX_ITER; $iter++) {
            // Biaya tereduksi r_j = c_j - c_B · A_j ; pilih indeks terkecil dengan r_j < 0 (Bland)
            $enter = -1;
            $inBasis = array_flip($basis);
            for ($j = 0; $j < $N; $j++) {
                if (! $allowed[$j] || isset($inBasis[$j])) {
                    continue;
                }
                $r = $cost[$j];
                for ($i = 0; $i < $m; $i++) {
                    if ($T[$i][$j] != 0.0) {
                        $r -= $cost[$basis[$i]] * $T[$i][$j];
                    }
                }
                if ($r < -self::EPS) {
                    $enter = $j;
                    break;
                }
            }
            if ($enter < 0) {
                return 'optimal';
            }
            $leave = -1;
            $best = INF;
            for ($i = 0; $i < $m; $i++) {
                if ($T[$i][$enter] > self::EPS) {
                    $ratio = $T[$i][$N] / $T[$i][$enter];
                    if ($ratio < $best - 1e-12 || (abs($ratio - $best) <= 1e-12 && $basis[$i] < $basis[$leave])) {
                        $best = $ratio;
                        $leave = $i;
                    }
                }
            }
            if ($leave < 0) {
                return 'unbounded';
            }
            $this->pivot($T, $basis, $leave, $enter, $N);
        }

        return 'iteration_limit';
    }

    private function pivot(array &$T, array &$basis, int $r, int $c, int $N): void
    {
        $p = $T[$r][$c];
        for ($j = 0; $j <= $N; $j++) {
            $T[$r][$j] /= $p;
        }
        $m = count($T);
        for ($i = 0; $i < $m; $i++) {
            if ($i === $r) {
                continue;
            }
            $f = $T[$i][$c];
            if (abs($f) < 1e-15) {
                continue;
            }
            for ($j = 0; $j <= $N; $j++) {
                $T[$i][$j] -= $f * $T[$r][$j];
            }
        }
        $basis[$r] = $c;
    }

    private function ms(float $start): float
    {
        return (microtime(true) - $start) * 1000;
    }
}
