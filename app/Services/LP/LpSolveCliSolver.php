<?php

namespace App\Services\LP;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Integrasi solver eksternal lp_solve melalui baris perintah (symfony/process) — PRD §7.
 */
class LpSolveCliSolver implements LpSolverInterface
{
    public function __construct(private ?string $binary = null, private int $timeout = 20) {}

    public function name(): string
    {
        return 'lp_solve';
    }

    public function binary(): ?string
    {
        if ($this->binary && is_executable($this->binary)) {
            return $this->binary;
        }

        return (new ExecutableFinder)->find('lp_solve');
    }

    public function isAvailable(): bool
    {
        return $this->binary() !== null;
    }

    public function solve(LpModel $model): LpResult
    {
        $start = microtime(true);
        $bin = $this->binary();
        if (! $bin) {
            return new LpResult(LpResult::ERROR, solver: $this->name(), message: 'Binary lp_solve tidak ditemukan.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'ffl');
        $file = $tmp.'.lp';
        $bas = $tmp.'.bas';
        file_put_contents($file, LpFormatWriter::write($model));

        try {
            $process = new Process([$bin, '-S3', $file, '-wbas', $bas]);
            $process->setTimeout($this->timeout);
            $process->run();
            $out = $process->getOutput();
            $basis = is_file($bas) ? (string) file_get_contents($bas) : '';
        } finally {
            @unlink($file);
            @unlink($bas);
            @unlink($tmp);
        }

        $ms = (microtime(true) - $start) * 1000;
        $result = $this->parse($out, $model, $ms, $process->getErrorOutput());
        if ($result->isOptimal() && $basis !== '') {
            $this->polish($result, $model, $basis);
        }

        return $result;
    }

    /**
     * lp_solve hanya mencetak nilai variabel dengan 6 digit signifikan. Agar akurat hingga
     * 4 desimal (NF-06), solusi dihitung ulang secara eksak dari basis optimal (-wbas):
     * variabel non-basis = batasnya, kendala non-basis = rhs, lalu sistem B·x_B = b diselesaikan
     * dengan eliminasi Gauss (pivot parsial).
     */
    public function polish(LpResult $result, LpModel $model, string $basisText): void
    {
        $vars = $model->variables;
        $rows = [];
        foreach ($model->constraints as $c) {
            $rows[LpFormatWriter::label($c['name'])] = $c;
        }
        $basic = [];
        $atUpper = [];
        $tight = [];
        foreach (preg_split('/\R/', $basisText) as $line) {
            $p = preg_split('/\s+/', trim($line));
            if (in_array($p[0] ?? '', ['XU', 'XL'], true) && count($p) >= 3) {
                if (! isset($vars[$p[1]]) || ! isset($rows[$p[2]])) {
                    return; // format tak terduga: pakai nilai cetakan
                }
                $basic[$p[1]] = true;
                $tight[] = $p[2];
            } elseif (($p[0] ?? '') === 'UL' && isset($vars[$p[1] ?? ''])) {
                $atUpper[$p[1]] = true;
            }
        }
        $bVars = array_keys($basic);
        if (count($bVars) !== count($tight)) {
            return;
        }
        $x = [];
        foreach ($vars as $n => $b) {
            if (! isset($basic[$n])) {
                $x[$n] = isset($atUpper[$n]) && $b['hi'] !== null ? $b['hi'] : $b['lo'];
            }
        }
        $k = count($bVars);
        $A = [];
        foreach ($tight as $i => $rn) {
            $row = array_fill(0, $k + 1, 0.0);
            $rhs = $rows[$rn]['rhs'];
            foreach ($rows[$rn]['coefs'] as $v => $coef) {
                $j = array_search($v, $bVars, true);
                if ($j === false) {
                    $rhs -= $coef * ($x[$v] ?? 0.0);
                } else {
                    $row[$j] += $coef;
                }
            }
            $row[$k] = $rhs;
            $A[$i] = $row;
        }
        // Eliminasi Gauss-Jordan
        for ($c = 0; $c < $k; $c++) {
            $piv = $c;
            for ($r = $c + 1; $r < $k; $r++) {
                if (abs($A[$r][$c]) > abs($A[$piv][$c])) {
                    $piv = $r;
                }
            }
            if (abs($A[$piv][$c]) < 1e-12) {
                return; // singular
            }
            [$A[$c], $A[$piv]] = [$A[$piv], $A[$c]];
            for ($r = 0; $r < $k; $r++) {
                if ($r === $c) {
                    continue;
                }
                $f = $A[$r][$c] / $A[$c][$c];
                if ($f != 0.0) {
                    for ($j = $c; $j <= $k; $j++) {
                        $A[$r][$j] -= $f * $A[$c][$j];
                    }
                }
            }
        }
        foreach ($bVars as $j => $n) {
            $x[$n] = $A[$j][$k] / $A[$j][$j];
        }
        // Validasi: harus konsisten dengan nilai cetakan lp_solve
        foreach ($x as $n => $v) {
            $printed = $result->values[$n] ?? 0.0;
            if (abs($v - $printed) > max(1e-3, 1e-5 * abs($printed))) {
                return;
            }
        }
        $obj = 0.0;
        foreach ($x as $n => $v) {
            $v = abs($v) < 1e-11 ? 0.0 : $v;
            $result->values[$n] = $v;
            $obj += ($model->objective[$n] ?? 0.0) * $v;
        }
        $result->objective = $obj;
    }

    public function parse(string $out, LpModel $model, float $ms = 0, string $err = ''): LpResult
    {
        if (stripos($out, 'infeasible') !== false) {
            return new LpResult(LpResult::INFEASIBLE, solver: $this->name(), message: 'Masalah tidak memiliki solusi layak.', durationMs: $ms);
        }
        if (stripos($out, 'unbounded') !== false) {
            return new LpResult(LpResult::UNBOUNDED, solver: $this->name(), message: 'Masalah tidak terbatas (unbounded).', durationMs: $ms);
        }
        if (! preg_match('/Value of objective function:\s*([-+0-9.eE]+)/', $out, $m)) {
            return new LpResult(LpResult::ERROR, solver: $this->name(), message: trim('Output lp_solve tidak dapat dibaca. '.$err), durationMs: $ms);
        }
        $objective = (float) $m[1];

        $values = array_fill_keys($model->variableNames(), 0.0);
        $section = substr($out, (int) strpos($out, 'Actual values of the variables'));
        $section = explode('Actual values of the constraints', $section)[0];
        foreach (preg_split('/\R/', $section) as $line) {
            if (preg_match('/^(\S+)\s+([-+0-9.eE]+)\s*$/', trim($line), $mm) && array_key_exists($mm[1], $values)) {
                $values[$mm[1]] = (float) $mm[2];
            }
        }

        return new LpResult(LpResult::OPTIMAL, $objective, $values, $this->name(), durationMs: $ms);
    }
}
