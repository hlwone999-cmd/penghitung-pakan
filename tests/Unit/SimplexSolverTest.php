<?php

namespace Tests\Unit;

use App\Services\Lp\LpProblem;
use App\Services\Lp\LpSolution;
use App\Services\Lp\LpSolveCliSolver;
use App\Services\Lp\SimplexSolver;
use PHPUnit\Framework\TestCase;

class SimplexSolverTest extends TestCase
{
    public function test_masalah_diet_klasik_dua_bahan(): void
    {
        // min 2x + 3y ; x + y = 1 ; 10x + 30y >= 20  -> x = y = 0.5, z = 2.5
        $p = new LpProblem([2, 3], ['x', 'y'], [0, 0], [INF, INF]);
        $p->addConstraint('total', [1, 1], '=', 1);
        $p->addConstraint('pk', [10, 30], '>=', 20);
        $s = (new SimplexSolver)->solve($p);

        $this->assertSame(LpSolution::OPTIMAL, $s->status);
        $this->assertEqualsWithDelta(0.5, $s->x[0], 1e-9);
        $this->assertEqualsWithDelta(0.5, $s->x[1], 1e-9);
        $this->assertEqualsWithDelta(2.5, $s->objective, 1e-9);
    }

    public function test_batas_bawah_dan_atas_dihormati(): void
    {
        $p = new LpProblem([1, 5, 9], ['a', 'b', 'c'], [0, 0.2, 0], [0.5, 1, 1]);
        $p->addConstraint('total', [1, 1, 1], '=', 1);
        $s = (new SimplexSolver)->solve($p);

        $this->assertTrue($s->isOptimal());
        $this->assertEqualsWithDelta(0.5, $s->x[0], 1e-9);  // bahan termurah mentok batas atas
        $this->assertEqualsWithDelta(0.5, $s->x[1], 1e-9);
        $this->assertEqualsWithDelta(0.0, $s->x[2], 1e-9);
    }

    public function test_infeasible_terdeteksi(): void
    {
        $p = new LpProblem([1, 1], ['x', 'y'], [0, 0], [1, 1]);
        $p->addConstraint('total', [1, 1], '=', 1);
        $p->addConstraint('pk', [10, 20], '>=', 50);
        $this->assertSame(LpSolution::INFEASIBLE, (new SimplexSolver)->solve($p)->status);
    }

    public function test_unbounded_terdeteksi(): void
    {
        $p = new LpProblem([-1, 0], ['x', 'y'], [0, 0], [INF, INF]);
        $p->addConstraint('c', [1, -1], '>=', 0);
        $this->assertSame(LpSolution::UNBOUNDED, (new SimplexSolver)->solve($p)->status);
    }

    public function test_konsisten_dengan_lp_solve_pada_masalah_acak(): void
    {
        $cli = new LpSolveCliSolver;
        if (! $cli->available()) {
            $this->markTestSkipped('lp_solve tidak terpasang.');
        }
        mt_srand(42);
        for ($t = 0; $t < 60; $t++) {
            $n = mt_rand(2, 10);
            $obj = $lo = $up = [];
            for ($i = 0; $i < $n; $i++) {
                $obj[] = mt_rand(100, 9000);
                $lo[] = mt_rand(0, 3) === 0 ? mt_rand(0, 10) / 100 : 0;
                $up[] = mt_rand(0, 2) === 0 ? mt_rand(20, 100) / 100 : 1;
            }
            $p = new LpProblem($obj, array_map(fn ($i) => "v{$i}", range(0, $n - 1)), $lo, $up);
            $p->addConstraint('T', array_fill(0, $n, 1), '=', 1);
            for ($j = 0, $k = mt_rand(1, 5); $j < $k; $j++) {
                $co = [];
                for ($i = 0; $i < $n; $i++) {
                    $co[] = mt_rand(0, 5000) / 100;
                }
                $p->addConstraint("c{$j}", $co, mt_rand(0, 1) ? '>=' : '<=', mt_rand(500, 3000) / 100);
            }
            $a = (new SimplexSolver)->solve($p);
            $b = $cli->solve($p);
            $this->assertSame($b->status, $a->status, "status berbeda pada kasus {$t}");
            if ($a->isOptimal()) {
                $this->assertEqualsWithDelta($b->objective, $a->objective, 1e-4 * max(1, abs($b->objective)));
            }
        }
    }
}
