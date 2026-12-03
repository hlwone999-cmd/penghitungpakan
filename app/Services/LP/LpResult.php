<?php

namespace App\Services\LP;

class LpResult
{
    public const OPTIMAL = 'optimal';

    public const INFEASIBLE = 'infeasible';

    public const UNBOUNDED = 'unbounded';

    public const ERROR = 'error';

    /**
     * @param  array<string, float>  $values
     */
    public function __construct(
        public string $status,
        public ?float $objective = null,
        public array $values = [],
        public string $solver = '',
        public ?string $message = null,
        public float $durationMs = 0.0,
    ) {}

    public function isOptimal(): bool
    {
        return $this->status === self::OPTIMAL;
    }
}
