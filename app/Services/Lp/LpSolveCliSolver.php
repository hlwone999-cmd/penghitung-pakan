<?php

namespace App\Services\Lp;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Integrasi solver eksternal lp_solve melalui CLI (symfony/process).
 * Model ditulis dalam format LP lp_solve, lalu output dibaca kembali.
 */
class LpSolveCliSolver implements LpSolver
{
    public function __construct(private ?string $binary = null, private int $timeout = 20) {}

    public function name(): string
    {
        return 'lp_solve (CLI eksternal)';
    }

    public function binary(): ?string
    {
        if ($this->binary && is_executable($this->binary)) {
            return $this->binary;
        }

        return (new ExecutableFinder)->find('lp_solve');
    }

    public function available(): bool
    {
        return $this->binary() !== null;
    }

    public function toLpFormat(LpProblem $p): string
    {
        $var = fn (int $i) => 'x'.$i;
        $term = function (array $coef) use ($var): string {
            $parts = [];
            foreach ($coef as $i => $v) {
                if (abs($v) < 1e-15) {
                    continue;
                }
                $parts[] = ($v < 0 ? '-' : '+').$this->num(abs($v)).' '.$var($i);
            }

            return $parts ? implode(' ', $parts) : '0 '.$var(0);
        };

        $out = "/* FeedFormulation - model LP minimisasi biaya */\n";
        $out .= 'min: '.$term($p->objective).";\n\n";
        foreach ($p->constraints as $k => $c) {
            $out .= 'R'.($k + 1).': '.$term($c['coef']).' '.$c['op'].' '.$this->num($c['rhs']).";\n";
        }
        $out .= "\n";
        foreach ($p->varNames as $i => $_) {
            $l = (float) ($p->lower[$i] ?? 0);
            $u = (float) ($p->upper[$i] ?? INF);
            if ($l != 0.0) {
                $out .= $var($i).' >= '.$this->num($l).";\n";
            }
            if (is_finite($u)) {
                $out .= $var($i).' <= '.$this->num($u).";\n";
            }
        }

        return $out;
    }

    public function solve(LpProblem $p): LpSolution
    {
        $bin = $this->binary();
        if (! $bin) {
            return new LpSolution(LpSolution::ERROR, solver: $this->name(), message: 'Binary lp_solve tidak ditemukan.');
        }

        $process = new Process([$bin, '-S4', '-e', '1e-9']);
        $process->setInput($this->toLpFormat($p));
        $process->setTimeout($this->timeout);
        $process->run();
        $output = $process->getOutput();

        if (str_contains($output, 'infeasible')) {
            return new LpSolution(LpSolution::INFEASIBLE, solver: $this->name(), message: 'lp_solve: problem infeasible.');
        }
        if (str_contains($output, 'unbounded')) {
            return new LpSolution(LpSolution::UNBOUNDED, solver: $this->name(), message: 'lp_solve: problem unbounded.');
        }
        if (! str_contains($output, 'Actual values of the variables')) {
            return new LpSolution(LpSolution::ERROR, solver: $this->name(), message: 'Output lp_solve tidak dikenali: '.trim($process->getErrorOutput() ?: $output));
        }

        $n = $p->jumlahVariabel();
        $x = array_fill(0, $n, 0.0);
        $section = explode('Actual values of the variables:', $output, 2)[1];
        $section = explode('Actual values of the constraints:', $section, 2)[0];
        foreach (preg_split('/\R/', $section) as $line) {
            if (preg_match('/^\s*x(\d+)\s+([-+0-9.eE]+)\s*$/', $line, $mm)) {
                $x[(int) $mm[1]] = (float) $mm[2];
            }
        }
        $obj = 0.0;
        foreach ($x as $i => $v) {
            $obj += $p->objective[$i] * $v;
        }

        return new LpSolution(LpSolution::OPTIMAL, $x, $obj, $this->name());
    }

    private function num(float $v): string
    {
        return rtrim(rtrim(sprintf('%.12F', $v), '0'), '.') ?: '0';
    }
}
