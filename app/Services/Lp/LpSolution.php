<?php

namespace App\Services\Lp;

final class LpSolution
{
    public const OPTIMAL = 'optimal';

    public const INFEASIBLE = 'infeasible';

    public const UNBOUNDED = 'unbounded';

    public const ERROR = 'error';

    /** @param list<float> $x */
    public function __construct(
        public string $status,
        public array $x = [],
        public ?float $objective = null,
        public string $solver = '',
        public int $iterations = 0,
        public ?string $message = null,
    ) {}

    public function isOptimal(): bool
    {
        return $this->status === self::OPTIMAL;
    }
}
