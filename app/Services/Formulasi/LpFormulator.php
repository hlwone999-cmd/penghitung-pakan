<?php

namespace App\Services\Formulasi;

use App\Services\Lp\LpProblem;
use App\Services\Lp\LpSolution;
use App\Services\Lp\LpSolver;
use App\Services\Lp\SimplexSolver;

/**
 * Menyusun model Linear Programming formulasi ransum dari snapshot (R-06):
 *
 *   Variabel keputusan : x_i = proporsi bahan i (pada basis kebutuhan: AF atau DM)
 *   Fungsi objektif    : min Σ harga_i × x_i
 *   Kendala            : Σ x_i = 1 (total 100%)
 *                        Σ nutrisi_ij × x_i ≥ min_j  dan/atau  ≤ maks_j
 *                        batas_min_i ≤ x_i ≤ batas_maks_i
 *
 * Kendala BK pada basis DM dilinearkan: BK_ransum = 1 / Σ(x_i / BK_i), sehingga
 *   BK ≥ m  ⇔  Σ x_i·(m/BK_i) ≤ 1   dan   BK ≤ M  ⇔  Σ x_i·(M/BK_i) ≥ 1.
 */
class LpFormulator
{
    public function __construct(
        private LpSolver $solver = new SimplexSolver,
        private NutrientCalculator $calculator = new NutrientCalculator,
    ) {}

    /** @return array{0:LpProblem,1:array} model dan meta kendala */
    public function buildModel(array $snapshot): array
    {
        $basis = $snapshot['basis'];
        $bahan = $snapshot['bahan'];
        $n = count($bahan);

        $cost = [];
        $lower = [];
        $upper = [];
        $names = [];
        foreach ($bahan as $b) {
            $cost[] = NutrientCalculator::hargaBasis($b, $basis);
            $lower[] = max(0.0, (float) ($b['min'] ?? 0)) / 100;
            $upper[] = min(100.0, (float) ($b['max'] ?? 100)) / 100;
            $names[] = $b['kode'];
        }
        $p = new LpProblem($cost, $names, $lower, $upper);
        $meta = [];

        $p->addConstraint('TOTAL', array_fill(0, $n, 1.0), '=', 1.0);
        $meta[] = ['nama' => 'TOTAL', 'jenis' => 'total', 'kode' => null];

        foreach ($snapshot['kebutuhan'] ?? [] as $req) {
            $kode = $req['kode'];
            foreach (['min' => '>=', 'max' => '<='] as $sisi => $op) {
                $batas = $req[$sisi] ?? null;
                if ($batas === null) {
                    continue;
                }
                $batas = (float) $batas;
                if ($kode === NutrientCalculator::BK && $basis === 'DM') {
                    if ($batas <= 0) {
                        continue;
                    }
                    $coef = array_map(fn ($b) => $batas / NutrientCalculator::bk($b), $bahan);
                    $p->addConstraint("{$kode}_{$sisi}", $coef, $sisi === 'min' ? '<=' : '>=', 1.0);
                } else {
                    $coef = array_map(fn ($b) => NutrientCalculator::nilaiBasis($b, $kode, $basis) ?? 0.0, $bahan);
                    $p->addConstraint("{$kode}_{$sisi}", $coef, $op, $batas);
                }
                $meta[] = ['nama' => "{$kode}_{$sisi}", 'jenis' => $sisi, 'kode' => $kode, 'batas' => $batas];
            }
        }

        return [$p, $meta];
    }

    public function solve(array $snapshot): array
    {
        [$problem, $meta] = $this->buildModel($snapshot);
        $t0 = microtime(true);
        $sol = $this->solver->solve($problem);
        $waktu = round((microtime(true) - $t0) * 1000, 2);

        $hasil = [
            'metode' => 'LP',
            'status' => $sol->status,
            'solver' => $sol->solver,
            'iterasi' => $sol->iterations,
            'waktu_ms' => $waktu,
            'pesan' => $sol->message,
            'model' => $this->ringkasModel($problem),
            'komposisi' => [],
            'evaluasi' => null,
            'kendala' => [],
            'diagnosis' => null,
        ];

        if ($sol->isOptimal()) {
            $komposisi = [];
            foreach ($snapshot['bahan'] as $i => $b) {
                $komposisi[$b['id']] = round($sol->x[$i] * 100, 4);
            }
            $komposisi = $this->bulatkanKe100($komposisi);
            $hasil['komposisi'] = $komposisi;
            $hasil['objektif'] = round($sol->objective, 4);
            $hasil['evaluasi'] = $this->calculator->evaluate($snapshot, $komposisi);
            $hasil['kendala'] = $this->analisisKendala($snapshot, $hasil['evaluasi'], $komposisi);
        } elseif ($sol->status === LpSolution::INFEASIBLE) {
            $hasil['diagnosis'] = $this->diagnosis($snapshot);
            if (! empty($hasil['diagnosis']['komposisi'])) {
                $hasil['evaluasi'] = $this->calculator->evaluate($snapshot, $hasil['diagnosis']['komposisi']);
            }
        }

        return $hasil;
    }

    /**
     * Nilai slack/surplus tiap kendala pada solusi optimal.
     */
    public function analisisKendala(array $snapshot, array $evaluasi, array $komposisi): array
    {
        $rows = [];
        $nutrisi = collect($evaluasi['nutrisi'])->keyBy('kode');
        foreach ($snapshot['kebutuhan'] ?? [] as $req) {
            $nv = $nutrisi->get($req['kode']);
            if (! $nv) {
                continue;
            }
            foreach (['min', 'max'] as $sisi) {
                if (($req[$sisi] ?? null) === null) {
                    continue;
                }
                $batas = (float) $req[$sisi];
                $selisih = $sisi === 'min' ? $nv['nilai'] - $batas : $batas - $nv['nilai'];
                $rows[] = [
                    'kendala' => $req['kode'].($sisi === 'min' ? ' ≥ ' : ' ≤ ').$batas,
                    'kode' => $req['kode'],
                    'jenis' => $sisi === 'min' ? 'Minimum' : 'Maksimum',
                    'batas' => $batas,
                    'nilai' => $nv['nilai'],
                    'satuan' => $nv['satuan'],
                    'label_selisih' => $sisi === 'min' ? 'surplus' : 'slack',
                    'selisih' => round($selisih, 4),
                    'aktif' => abs($selisih) <= max(1e-4, abs($batas) * 1e-5),
                ];
            }
        }
        foreach ($snapshot['bahan'] as $b) {
            $x = (float) ($komposisi[$b['id']] ?? 0);
            if (($b['min'] ?? 0) > 0 && abs($x - $b['min']) <= 1e-4) {
                $rows[] = ['kendala' => "{$b['nama']} ≥ {$b['min']}%", 'kode' => $b['kode'], 'jenis' => 'Batas bahan', 'batas' => $b['min'], 'nilai' => $x, 'satuan' => '%', 'label_selisih' => 'surplus', 'selisih' => 0.0, 'aktif' => true];
            }
            if (($b['max'] ?? 100) < 100 && abs($x - $b['max']) <= 1e-4) {
                $rows[] = ['kendala' => "{$b['nama']} ≤ {$b['max']}%", 'kode' => $b['kode'], 'jenis' => 'Batas bahan', 'batas' => $b['max'], 'nilai' => $x, 'satuan' => '%', 'label_selisih' => 'slack', 'selisih' => 0.0, 'aktif' => true];
            }
        }

        return $rows;
    }

    /**
     * Diagnosis infeasibility dengan LP elastis: setiap kendala nutrisi diberi
     * variabel deviasi berbobot; meminimalkan total deviasi (ternormalisasi) menunjukkan
     * kendala mana yang paling tidak dapat dipenuhi dan seberapa besar kekurangannya.
     */
    public function diagnosis(array $snapshot): array
    {
        $bahan = $snapshot['bahan'];
        $n = count($bahan);
        $sumMin = array_sum(array_map(fn ($b) => (float) ($b['min'] ?? 0), $bahan));
        $sumMax = array_sum(array_map(fn ($b) => (float) ($b['max'] ?? 100), $bahan));
        $masalahBatas = [];
        if ($sumMin > 100 + 1e-6) {
            $masalahBatas[] = 'Jumlah batas minimum bahan '.round($sumMin, 4).'% melebihi 100%.';
        }
        if ($sumMax < 100 - 1e-6) {
            $masalahBatas[] = 'Jumlah batas maksimum bahan '.round($sumMax, 4).'% kurang dari 100%; komposisi tidak bisa mencapai 100%.';
        }
        if ($masalahBatas) {
            return ['penyebab' => $masalahBatas, 'pelanggaran' => [], 'komposisi' => []];
        }

        [$base, $meta] = $this->buildModel($snapshot);
        $nut = array_slice($base->constraints, 1);
        $k = count($nut);
        $obj = array_merge(array_fill(0, $n, 0.0), array_fill(0, $k, 0.0));
        foreach ($nut as $j => $c) {
            $obj[$n + $j] = 1.0 / max(abs($c['rhs']), 1e-3);
        }
        // Tambahkan sedikit bobot biaya agar solusi kompromi tetap ekonomis.
        $maxCost = max(array_map('abs', $base->objective) ?: [1.0]) ?: 1.0;
        for ($i = 0; $i < $n; $i++) {
            $obj[$i] = 1e-6 * $base->objective[$i] / $maxCost;
        }
        $lower = array_merge($base->lower, array_fill(0, $k, 0.0));
        $upper = array_merge($base->upper, array_fill(0, $k, INF));
        $names = array_merge($base->varNames, array_map(fn ($c) => 'dev_'.$c['name'], $nut));
        $e = new LpProblem($obj, $names, $lower, $upper);
        $e->addConstraint('TOTAL', array_merge(array_fill(0, $n, 1.0), array_fill(0, $k, 0.0)), '=', 1.0);
        foreach ($nut as $j => $c) {
            $dev = array_fill(0, $k, 0.0);
            // >= : a·x + d >= b ;  <= : a·x - d <= b
            $dev[$j] = $c['op'] === '>=' ? 1.0 : -1.0;
            $e->addConstraint($c['name'], array_merge($c['coef'], $dev), $c['op'], $c['rhs']);
        }
        $sol = $this->solver->solve($e);
        if (! $sol->isOptimal()) {
            return ['penyebab' => ['Batas penggunaan bahan tidak konsisten.'], 'pelanggaran' => [], 'komposisi' => []];
        }

        $komposisi = [];
        foreach ($bahan as $i => $b) {
            $komposisi[$b['id']] = round($sol->x[$i] * 100, 4);
        }
        $komposisi = $this->bulatkanKe100($komposisi);
        $eval = $this->calculator->evaluate($snapshot, $komposisi);
        $nutrisi = collect($eval['nutrisi'])->keyBy('kode');
        $pelanggaran = [];
        foreach ($nut as $j => $c) {
            if ($sol->x[$n + $j] <= 1e-7) {
                continue;
            }
            $m = $meta[$j + 1];
            $nv = $nutrisi->get($m['kode']);
            $pelanggaran[] = [
                'kode' => $m['kode'],
                'jenis' => $m['jenis'] === 'min' ? 'Minimum' : 'Maksimum',
                'batas' => $m['batas'],
                'tercapai' => $nv['nilai'] ?? null,
                'satuan' => $nv['satuan'] ?? '',
                'selisih' => $nv ? round($nv['nilai'] - $m['batas'], 4) : null,
                'saran' => $this->saran($snapshot, $m['kode'], $m['jenis']),
            ];
        }

        return [
            'penyebab' => $pelanggaran ? [] : ['Kombinasi kendala tidak dapat dipenuhi bersamaan.'],
            'pelanggaran' => $pelanggaran,
            'komposisi' => $komposisi,
        ];
    }

    /** Saran bahan: yang terkaya (untuk kekurangan) atau termiskin (untuk kelebihan) nutrisi tsb. */
    private function saran(array $snapshot, string $kode, string $jenis): string
    {
        $basis = $snapshot['basis'];
        $kandidat = collect($snapshot['bahan'])->map(fn ($b) => ['nama' => $b['nama'], 'v' => NutrientCalculator::nilaiBasis($b, $kode, $basis), 'max' => $b['max'] ?? 100])
            ->filter(fn ($r) => $r['v'] !== null);
        if ($kandidat->isEmpty()) {
            return 'Tidak ada bahan terpilih yang memiliki data '.$kode.'.';
        }
        $sorted = $jenis === 'min' ? $kandidat->sortByDesc('v') : $kandidat->sortBy('v');
        $top = $sorted->first();

        return $jenis === 'min'
            ? "Tambahkan bahan kaya {$kode} (mis. bahan lain dari database) atau longgarkan batas maks {$top['nama']} (saat ini {$top['max']}%)."
            : "Kurangi bahan tinggi {$kode} atau tambahkan bahan rendah {$kode} seperti {$top['nama']}.";
    }

    /** Pastikan total tepat 100 setelah pembulatan 4 desimal. */
    private function bulatkanKe100(array $komposisi): array
    {
        $sum = round(array_sum($komposisi), 4);
        $diff = round(100 - $sum, 4);
        if ($diff != 0.0 && abs($diff) < 0.01 && $komposisi) {
            $maxKey = array_search(max($komposisi), $komposisi, true);
            $komposisi[$maxKey] = round($komposisi[$maxKey] + $diff, 4);
        }

        return $komposisi;
    }

    private function ringkasModel(LpProblem $p): array
    {
        return [
            'variabel' => count($p->objective),
            'kendala' => count($p->constraints),
            'kendala_batas' => count(array_filter($p->upper, 'is_finite')) + count(array_filter($p->lower, fn ($l) => $l > 0)),
        ];
    }
}
