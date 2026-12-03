<?php

namespace App\Services\Lp;

/**
 * Memilih solver sesuai konfigurasi (config/formulasi.php).
 * Bila lp_solve dipilih tetapi binary tidak tersedia, otomatis kembali ke simplex native.
 */
class SolverFactory
{
    public static function make(?string $driver = null): LpSolver
    {
        $driver ??= config('formulasi.solver', 'native');

        if ($driver === 'lp_solve') {
            $cli = new LpSolveCliSolver(config('formulasi.lp_solve_path'), (int) config('formulasi.timeout', 20));
            if ($cli->available()) {
                return $cli;
            }
        }

        return new SimplexSolver;
    }

    /** @return array<string,string> driver => label, beserta status ketersediaan */
    public static function daftar(): array
    {
        $cli = new LpSolveCliSolver(config('formulasi.lp_solve_path'));

        return [
            'native' => 'Simplex dua fase (PHP native) — selalu tersedia',
            'lp_solve' => 'lp_solve CLI — '.($cli->available() ? 'terdeteksi di server' : 'tidak terdeteksi (fallback ke native)'),
        ];
    }
}
