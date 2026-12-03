<?php

namespace App\Services\Lp;

/**
 * Model Linear Programming bentuk umum (minimisasi):
 *   min  c·x
 *   s.t. a_k·x (<=|>=|=) b_k
 *        l_i <= x_i <= u_i
 */
final class LpProblem
{
    /** @var list<array{name:string, coef:list<float>, op:string, rhs:float}> */
    public array $constraints = [];

    /**
     * @param  list<float>  $objective
     * @param  list<string>  $varNames
     * @param  list<float>  $lower
     * @param  list<float>  $upper  gunakan INF untuk tanpa batas atas
     */
    public function __construct(
        public array $objective,
        public array $varNames,
        public array $lower,
        public array $upper,
    ) {}

    public function addConstraint(string $name, array $coef, string $op, float $rhs): void
    {
        if (! in_array($op, ['<=', '>=', '='], true)) {
            throw new \InvalidArgumentException("Operator kendala tidak dikenal: {$op}");
        }
        $this->constraints[] = ['name' => $name, 'coef' => array_values(array_map('floatval', $coef)), 'op' => $op, 'rhs' => $rhs];
    }

    public function jumlahVariabel(): int
    {
        return count($this->objective);
    }
}
