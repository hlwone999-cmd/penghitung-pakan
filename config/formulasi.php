<?php

return [
    /*
    | Solver Linear Programming: 'native' (simplex PHP, tanpa dependensi)
    | atau 'lp_solve' (binary eksternal via symfony/process). Jika lp_solve
    | tidak ditemukan, sistem otomatis memakai solver native.
    */
    'solver' => env('LP_SOLVER', 'native'),
    'lp_solve_path' => env('LP_SOLVE_PATH'),
    'timeout' => env('LP_SOLVER_TIMEOUT', 20),

    // Ukuran batch default (kg as-fed) untuk menghitung berat & total biaya.
    'jumlah_kg_default' => 100,

    // Presisi hasil perhitungan (NF-06).
    'desimal' => 4,
];
