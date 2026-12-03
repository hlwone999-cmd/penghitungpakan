<?php

namespace App\Services\LP;

/**
 * Model Linear Programming generik (minimisasi).
 *
 *   min  Σ c_j x_j
 *   s.t. Σ a_ij x_j  (>= | <= | =)  b_i
 *        lo_j <= x_j <= hi_j
 */
class LpModel
{
    /** @var array<string, array{lo: float, hi: float|null}> */
    public array $variables = [];

    /** @var array<string, float> */
    public array $objective = [];

    /** @var array<int, array{name: string, coefs: array<string, float>, op: string, rhs: float}> */
    public array $constraints = [];

    public function addVariable(string $name, float $lo = 0.0, ?float $hi = null, float $cost = 0.0): self
    {
        $this->variables[$name] = ['lo' => $lo, 'hi' => $hi];
        $this->objective[$name] = $cost;

        return $this;
    }

    public function addConstraint(string $name, array $coefs, string $op, float $rhs): self
    {
        if (! in_array($op, ['>=', '<=', '='], true)) {
            throw new \InvalidArgumentException("Operator kendala tidak valid: {$op}");
        }
        $this->constraints[] = ['name' => $name, 'coefs' => $coefs, 'op' => $op, 'rhs' => $rhs];

        return $this;
    }

    public function variableNames(): array
    {
        return array_keys($this->variables);
    }

    /** Representasi teks (format lp_solve) untuk ditampilkan / diunduh. */
    public function toLpFormat(): string
    {
        return LpFormatWriter::write($this);
    }
}
