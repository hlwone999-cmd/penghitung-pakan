<?php

namespace App\Services\Lp;

/**
 * Solver Linear Programming murni PHP: metode Simplex dua fase (tableau padat).
 *
 * - Batas bawah ditangani dengan substitusi x = l + y.
 * - Batas atas ditambahkan sebagai kendala y <= u - l.
 * - Fase 1 meminimalkan jumlah variabel artifisial (uji kelayakan).
 * - Fase 2 meminimalkan fungsi objektif asli.
 * - Aturan Dantzig dengan pengalihan ke aturan Bland untuk mencegah cycling.
 *
 * Cocok untuk ukuran masalah formulasi ransum (puluhan variabel & kendala)
 * dan tidak membutuhkan binary eksternal sehingga berjalan di hosting mana pun.
 */
class SimplexSolver implements LpSolver
{
    private const EPS = 1e-10;

    private const FEAS_TOL = 1e-8;

    private int $iterations = 0;

    public function __construct(private int $maxIterations = 20000) {}

    public function name(): string
    {
        return 'Simplex dua fase (PHP native)';
    }

    public function solve(LpProblem $p): LpSolution
    {
        $this->iterations = 0;
        $n = $p->jumlahVariabel();
        $lower = [];
        $upper = [];
        for ($i = 0; $i < $n; $i++) {
            $l = (float) ($p->lower[$i] ?? 0.0);
            $u = (float) ($p->upper[$i] ?? INF);
            if (! is_finite($l)) {
                return new LpSolution(LpSolution::ERROR, solver: $this->name(), message: 'Variabel bebas (tanpa batas bawah) tidak didukung.');
            }
            if ($u < $l - self::FEAS_TOL) {
                return new LpSolution(LpSolution::INFEASIBLE, solver: $this->name(), message: "Batas atas < batas bawah pada {$p->varNames[$i]}.");
            }
            $lower[$i] = $l;
            $upper[$i] = $u;
        }

        // 1) Susun baris dalam variabel y = x - l.
        $rows = [];
        foreach ($p->constraints as $c) {
            $a = array_pad($c['coef'], $n, 0.0);
            $b = $c['rhs'];
            for ($i = 0; $i < $n; $i++) {
                $b -= $a[$i] * $lower[$i];
            }
            $rows[] = [$a, $c['op'], $b];
        }
        for ($i = 0; $i < $n; $i++) {
            if (is_finite($upper[$i])) {
                $a = array_fill(0, $n, 0.0);
                $a[$i] = 1.0;
                $rows[] = [$a, '<=', $upper[$i] - $lower[$i]];
            }
        }

        // 2) Skala baris & pastikan rhs >= 0.
        foreach ($rows as $k => [$a, $op, $b]) {
            $scale = max(array_map('abs', $a) ?: [0.0]);
            if ($scale < self::EPS) {
                // Baris kosong: periksa konsistensi saja.
                $ok = match ($op) {
                    '<=' => $b >= -self::FEAS_TOL,
                    '>=' => $b <= self::FEAS_TOL,
                    default => abs($b) <= self::FEAS_TOL,
                };
                if (! $ok) {
                    return new LpSolution(LpSolution::INFEASIBLE, solver: $this->name(), message: 'Kendala tanpa koefisien tidak dapat dipenuhi.');
                }
                unset($rows[$k]);

                continue;
            }
            $a = array_map(fn ($v) => $v / $scale, $a);
            $b /= $scale;
            if ($b < 0) {
                $a = array_map(fn ($v) => -$v, $a);
                $b = -$b;
                $op = $op === '<=' ? '>=' : ($op === '>=' ? '<=' : '=');
            }
            $rows[$k] = [$a, $op, $b];
        }
        $rows = array_values($rows);
        $m = count($rows);

        // 3) Bangun tableau.
        $nSlack = 0;
        $nArt = 0;
        foreach ($rows as [, $op]) {
            if ($op !== '=') {
                $nSlack++;
            }
            if ($op !== '<=') {
                $nArt++;
            }
        }
        $cols = $n + $nSlack + $nArt;
        $artStart = $n + $nSlack;
        $T = [];
        $rhs = [];
        $basis = [];
        $s = $n;
        $art = $artStart;
        foreach ($rows as $r => [$a, $op, $b]) {
            $row = array_fill(0, $cols, 0.0);
            for ($i = 0; $i < $n; $i++) {
                $row[$i] = $a[$i];
            }
            if ($op === '<=') {
                $row[$s] = 1.0;
                $basis[$r] = $s++;
            } elseif ($op === '>=') {
                $row[$s++] = -1.0;
                $row[$art] = 1.0;
                $basis[$r] = $art++;
            } else {
                $row[$art] = 1.0;
                $basis[$r] = $art++;
            }
            $T[$r] = $row;
            $rhs[$r] = $b;
        }

        // 4) Fase 1.
        if ($nArt > 0) {
            $cost1 = array_fill(0, $cols, 0.0);
            for ($j = $artStart; $j < $cols; $j++) {
                $cost1[$j] = 1.0;
            }
            $status = $this->simplex($T, $rhs, $basis, $cost1, $cols);
            if ($status !== LpSolution::OPTIMAL) {
                return new LpSolution(LpSolution::ERROR, solver: $this->name(), iterations: $this->iterations, message: 'Fase 1 gagal konvergen.');
            }
            $infeas = 0.0;
            foreach ($basis as $r => $bj) {
                if ($bj >= $artStart) {
                    $infeas += $rhs[$r];
                }
            }
            if ($infeas > 1e-7) {
                return new LpSolution(LpSolution::INFEASIBLE, solver: $this->name(), iterations: $this->iterations, message: 'Tidak ada komposisi yang memenuhi seluruh kendala.');
            }
            // Keluarkan variabel artifisial yang tersisa di basis (degenerate).
            foreach (array_keys($basis) as $r) {
                if ($basis[$r] < $artStart) {
                    continue;
                }
                $pivotCol = null;
                for ($j = 0; $j < $artStart; $j++) {
                    if (abs($T[$r][$j]) > 1e-9) {
                        $pivotCol = $j;
                        break;
                    }
                }
                if ($pivotCol === null) {
                    // Baris redundan.
                    unset($T[$r], $rhs[$r], $basis[$r]);

                    continue;
                }
                $this->pivot($T, $rhs, $basis, $r, $pivotCol, $cols);
            }
        }

        // 5) Fase 2 (kolom artifisial dilarang masuk basis).
        $cost2 = array_fill(0, $cols, 0.0);
        for ($i = 0; $i < $n; $i++) {
            $cost2[$i] = (float) $p->objective[$i];
        }
        $status = $this->simplex($T, $rhs, $basis, $cost2, $artStart);
        if ($status === LpSolution::UNBOUNDED) {
            return new LpSolution(LpSolution::UNBOUNDED, solver: $this->name(), iterations: $this->iterations, message: 'Fungsi objektif tidak terbatas.');
        }
        if ($status !== LpSolution::OPTIMAL) {
            return new LpSolution(LpSolution::ERROR, solver: $this->name(), iterations: $this->iterations, message: 'Fase 2 gagal konvergen.');
        }

        $x = $lower;
        foreach ($basis as $r => $bj) {
            if ($bj < $n) {
                $x[$bj] += $rhs[$r];
            }
        }
        foreach ($x as $i => $v) {
            if (abs($v) < 1e-12) {
                $x[$i] = 0.0;
            }
        }
        $obj = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $obj += $p->objective[$i] * $x[$i];
        }

        return new LpSolution(LpSolution::OPTIMAL, $x, $obj, $this->name(), $this->iterations);
    }

    /**
     * Iterasi simplex pada tableau; kolom >= $allowedCols tidak boleh masuk basis.
     */
    private function simplex(array &$T, array &$rhs, array &$basis, array $cost, int $allowedCols): string
    {
        $cols = count($cost);
        $useBland = false;
        $localIter = 0;
        while (true) {
            if (++$this->iterations > $this->maxIterations) {
                return LpSolution::ERROR;
            }
            if (++$localIter > 50) {
                $useBland = true;
            }
            // Biaya tereduksi d_j = c_j - c_B · B^-1 A_j
            $enter = null;
            $best = -self::FEAS_TOL;
            for ($j = 0; $j < $allowedCols; $j++) {
                if (in_array($j, $basis, true)) {
                    continue;
                }
                $d = $cost[$j];
                foreach ($basis as $r => $bj) {
                    if ($cost[$bj] != 0.0 && $T[$r][$j] != 0.0) {
                        $d -= $cost[$bj] * $T[$r][$j];
                    }
                }
                if ($d < $best) {
                    $enter = $j;
                    if ($useBland) {
                        break;
                    }
                    $best = $d;
                }
            }
            if ($enter === null) {
                return LpSolution::OPTIMAL;
            }

            // Uji rasio minimum.
            $leave = null;
            $minRatio = INF;
            foreach ($basis as $r => $bj) {
                $a = $T[$r][$enter];
                if ($a > self::EPS) {
                    $ratio = $rhs[$r] / $a;
                    if ($ratio < $minRatio - 1e-12 || (abs($ratio - $minRatio) <= 1e-12 && $leave !== null && $bj < $basis[$leave])) {
                        $minRatio = $ratio;
                        $leave = $r;
                    }
                }
            }
            if ($leave === null) {
                return LpSolution::UNBOUNDED;
            }
            $this->pivot($T, $rhs, $basis, $leave, $enter, $cols);
        }
    }

    private function pivot(array &$T, array &$rhs, array &$basis, int $r, int $c, int $cols): void
    {
        $pv = $T[$r][$c];
        for ($j = 0; $j < $cols; $j++) {
            $T[$r][$j] /= $pv;
        }
        $rhs[$r] /= $pv;
        $T[$r][$c] = 1.0;
        foreach (array_keys($T) as $k) {
            if ($k === $r) {
                continue;
            }
            $f = $T[$k][$c];
            if (abs($f) < 1e-15) {
                continue;
            }
            $rowR = $T[$r];
            for ($j = 0; $j < $cols; $j++) {
                if ($rowR[$j] != 0.0) {
                    $T[$k][$j] -= $f * $rowR[$j];
                }
            }
            $T[$k][$c] = 0.0;
            $rhs[$k] -= $f * $rhs[$r];
            if (abs($rhs[$k]) < 1e-13) {
                $rhs[$k] = 0.0;
            }
        }
        $basis[$r] = $c;
    }
}
