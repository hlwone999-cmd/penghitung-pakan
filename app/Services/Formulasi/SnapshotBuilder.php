<?php

namespace App\Services\Formulasi;

use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\KebutuhanNutrisi;
use App\Models\Nutrisi;
use App\Models\Referensi;
use Illuminate\Validation\ValidationException;

/**
 * Membekukan data master (nutrisi bahan, harga, kebutuhan) ke dalam array JSON
 * agar hasil formulasi dapat direproduksi walau database berubah (R-10).
 */
class SnapshotBuilder
{
    public const VERSI = 1;

    /**
     * @param  array<int,array{bahan_id:int, harga?:float|null, min?:float|null, max?:float|null}>  $items
     * @param  array<int,array{nutrisi_id:int, min?:float|null, max?:float|null}>|null  $kebutuhanOverride
     */
    public function build(int $faseId, array $items, ?float $jumlahKg = null, ?array $kebutuhanOverride = null): array
    {
        $fase = FaseProduksi::with('ternak')->findOrFail($faseId);
        $ternak = $fase->ternak;
        $nutrisi = Nutrisi::urut()->get();

        $ids = array_map(fn ($i) => (int) $i['bahan_id'], $items);
        if (count($ids) === 0) {
            throw ValidationException::withMessages(['items' => 'Pilih minimal satu bahan pakan.']);
        }
        $bahanModels = BahanPakan::with(['kategori', 'referensi', 'komposisi.nutrisi', 'komposisi.referensi'])
            ->whereIn('id', $ids)->get()->keyBy('id');

        $refKode = [];
        $bahan = [];
        foreach ($items as $item) {
            $m = $bahanModels->get((int) $item['bahan_id']);
            if (! $m) {
                throw ValidationException::withMessages(['items' => 'Bahan pakan tidak ditemukan.']);
            }
            $nilai = [];
            $verif = [];
            $sumberNilai = [];
            foreach ($m->komposisi as $k) {
                if (! $k->nutrisi) {
                    continue;
                }
                $nilai[$k->nutrisi->kode] = (float) $k->nilai;
                $verif[$k->nutrisi->kode] = (bool) $k->terverifikasi;
                $sumberNilai[$k->nutrisi->kode] = $k->referensi?->kode ?? $k->sumber_ref;
                if ($k->referensi) {
                    $refKode[$k->referensi->kode] = true;
                }
            }
            if (($nilai['BK'] ?? 0) <= 0 && $m->basis !== $ternak->basis_kebutuhan) {
                // BK hanya wajib bila basis data bahan berbeda dengan basis kebutuhan ternak.
                throw ValidationException::withMessages(['items' => "Bahan {$m->nama} belum memiliki nilai BK, padahal formulasi ini berbasis ".($ternak->basis_kebutuhan === 'DM' ? 'bahan kering' : 'as-fed').'; konversi tidak dapat dilakukan.']);
            }
            if ($m->referensi) {
                $refKode[$m->referensi->kode] = true;
            }
            $min = isset($item['min']) && $item['min'] !== '' && $item['min'] !== null ? (float) $item['min'] : (float) $m->batas_min_default;
            $max = isset($item['max']) && $item['max'] !== '' && $item['max'] !== null ? (float) $item['max'] : (float) $m->batas_maks_default;
            $bahan[] = [
                'id' => $m->id,
                'kode' => $m->kode,
                'nama' => $m->nama,
                'kategori' => $m->kategori?->nama,
                'basis' => $m->basis,
                'harga' => isset($item['harga']) && $item['harga'] !== '' && $item['harga'] !== null ? (float) $item['harga'] : (float) $m->harga_per_kg,
                'min' => max(0.0, $min),
                'max' => min(100.0, $max),
                'sumber' => $m->referensi?->kode ?? $m->sumber,
                'nilai' => $nilai,
                'verifikasi' => $verif,
                'sumber_nilai' => $sumberNilai,
            ];
        }

        $override = collect($kebutuhanOverride ?? [])->keyBy(fn ($r) => (int) $r['nutrisi_id']);
        $kebutuhan = [];
        $reqModels = KebutuhanNutrisi::with(['nutrisi', 'referensi'])->where('fase_id', $fase->id)->get();
        foreach ($reqModels as $r) {
            if (! $r->nutrisi) {
                continue;
            }
            $o = $override->get($r->nutrisi_id);
            $kebutuhan[] = [
                'nutrisi_id' => $r->nutrisi_id,
                'kode' => $r->nutrisi->kode,
                'min' => $o ? $this->numOrNull($o['min'] ?? null) : $r->min_nilai,
                'max' => $o ? $this->numOrNull($o['max'] ?? null) : $r->max_nilai,
                'sumber' => $r->referensi?->kode ?? $r->sumber,
                'terverifikasi' => (bool) $r->terverifikasi,
                'diubah' => $o !== null && ($this->numOrNull($o['min'] ?? null) !== $r->min_nilai || $this->numOrNull($o['max'] ?? null) !== $r->max_nilai),
            ];
            if ($r->referensi) {
                $refKode[$r->referensi->kode] = true;
            }
        }

        $referensi = Referensi::whereIn('kode', array_keys($refKode))->orderBy('kode')->get()
            ->map(fn ($r) => ['kode' => $r->kode, 'sitasi' => $r->sitasi(), 'terverifikasi' => $r->terverifikasi])->all();

        return [
            'versi' => self::VERSI,
            'dibuat_pada' => now()->toIso8601String(),
            'basis' => $ternak->basis_kebutuhan,
            'jumlah_kg' => $jumlahKg ?? (float) config('formulasi.jumlah_kg_default', 100),
            'ternak' => [
                'id' => $ternak->id,
                'kode' => $ternak->kode,
                'nama' => $ternak->nama,
                'jenis_ternak' => $ternak->jenis_ternak,
            ],
            'fase' => [
                'id' => $fase->id,
                'nama_fase' => $fase->nama_fase,
                'keterangan' => $fase->keterangan,
                'konsumsi_bk_kg' => $fase->konsumsi_bk_kg,
            ],
            'nutrisi' => $nutrisi->map(fn ($n) => ['id' => $n->id, 'kode' => $n->kode, 'nama' => $n->nama, 'satuan' => $n->satuan])->values()->all(),
            'kebutuhan' => $kebutuhan,
            'bahan' => $bahan,
            'referensi' => $referensi,
        ];
    }

    private function numOrNull(mixed $v): ?float
    {
        return $v === null || $v === '' ? null : (float) $v;
    }
}
