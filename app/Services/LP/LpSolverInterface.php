<?php

namespace App\Services\LP;

interface LpSolverInterface
{
    public function solve(LpModel $model): LpResult;

    public function name(): string;

    public function isAvailable(): bool;
}
