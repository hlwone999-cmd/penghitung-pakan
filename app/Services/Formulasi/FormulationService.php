<?php

namespace App\Services\Formulasi;

use App\Models\BahanPakan;
use App\Models\Formulasi;
use App\Models\User;
use App\Services\Lp\SolverFactory;
use Illuminate\Support\Facades\DB;

/**
 * Orkestrasi formulasi: menyusun snapshot, menjalankan LP / evaluasi trial,
 * dan menyimpan hasil beserta snapshot ke database.
 */
class FormulationService
{
    public function __construct(
        private SnapshotBuilder $snapshots,
        private NutrientCalculator $calculator,
    ) {}

    public function snapshot(array $input): array
    {
        return $this->snapshots->build(
            (int) $input['fase_id'],
            $input['items'],
            isset($input['jumlah_kg']) ? (float) $input['jumlah_kg'] : null,
            $input['kebutuhan'] ?? null,
        );
    }

    public function optimasi(array $snapshot, ?string $driver = null): array
    {
        return (new LpFormulator(SolverFactory::make($driver), $this->calculator))->solve($snapshot);
    }

    public function trial(array $snapshot, array $komposisi): array
    {
        $eval = $this->calculator->evaluate($snapshot, $komposisi);

        return [
            'metode' => 'TRIAL',
            'status' => $eval['memenuhi'] ? 'feasible' : 'infeasible',
            'komposisi' => array_map(fn ($v) => round((float) $v, 4), $komposisi),
            'evaluasi' => $eval,
        ];
    }

    public function simpan(User $user, array $snapshot, array $hasil, string $nama, ?string $catatan = null): Formulasi
    {
        $eval = $hasil['evaluasi'];

        return DB::transaction(function () use ($user, $snapshot, $hasil, $nama, $catatan, $eval) {
            $f = Formulasi::create([
                'user_id' => $user->id,
                'ternak_id' => $snapshot['ternak']['id'],
                'fase_id' => $snapshot['fase']['id'],
                'nama' => $nama,
                'metode' => $hasil['metode'],
                'tanggal' => now()->toDateString(),
                'basis' => $snapshot['basis'],
                'jumlah_kg' => $snapshot['jumlah_kg'],
                'biaya_per_kg' => $eval['biaya']['per_kg_af'],
                'biaya_per_kg_bk' => $eval['biaya']['per_kg_bk'],
                'total_biaya' => $eval['biaya']['total'],
                'status' => $hasil['status'],
                'snapshot_data' => $snapshot,
                'hasil_data' => $hasil,
                'catatan' => $catatan,
            ]);
            foreach ($eval['bahan'] as $b) {
                if ($b['persen'] <= 0) {
                    continue;
                }
                $f->detail()->create([
                    'bahan_id' => BahanPakan::whereKey($b['id'])->exists() ? $b['id'] : null,
                    'nama_bahan' => $b['nama'],
                    'persentase' => $b['persen'],
                    'persentase_af' => $b['persen_af'],
                    'persentase_bk' => $b['persen_bk'],
                    'berat' => $b['berat_kg'],
                    'biaya_per_kg' => $b['harga_per_kg'],
                    'total_biaya' => $b['biaya'],
                ]);
            }

            return $f;
        });
    }
}
