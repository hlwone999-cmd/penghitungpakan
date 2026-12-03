<?php

namespace App\Services\LP;

class SolverFactory
{
    /** auto: lp_solve jika tersedia, jika tidak simplex PHP. */
    public static function make(?string $pilihan = null): LpSolverInterface
    {
        $pilihan ??= config('feedformulation.solver', 'auto');
        $lp = new LpSolveCliSolver(config('feedformulation.lp_solve_path') ?: null);

        return match ($pilihan) {
            'lp_solve' => $lp,
            'native', 'simplex-php' => new SimplexSolver,
            default => $lp->isAvailable() ? $lp : new SimplexSolver,
        };
    }
}
