<?php

namespace App\Services\Lp;

interface LpSolver
{
    public function solve(LpProblem $problem): LpSolution;

    public function name(): string;
}
