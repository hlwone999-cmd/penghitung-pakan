<?php

namespace App\Services\Formulasi;

/**
 * Kalkulator nutrisi & biaya ransum (R-08) yang bekerja di atas snapshot.
 *
 *   Nutrisi_akhir = Σ (Persentase_bahan_i × Nilai_nutrisi_bahan_i)
 *   Biaya_akhir   = Σ (Persentase_bahan_i × Harga_bahan_i)
 *
 * Konversi basis:
 *   nilai_DM = nilai_AF / (BK/100)       nilai_AF = nilai_DM × (BK/100)
 *   harga_DM = harga_AF / (BK/100)
 * BK (bahan kering) selalu dinyatakan sebagai % dari bahan segar (as-fed).
 *
 * Nilai nutrisi yang tidak tersedia (null) TIDAK diganti nol secara diam-diam:
 * dihitung sebagai 0 tetapi ditandai "tidak lengkap" dan dimunculkan sebagai peringatan.
 */
class NutrientCalculator
{
    public const BK = 'BK';

    private const TOL = 1e-6;

    public static function bk(array $bahan): ?float
    {
        $v = $bahan['nilai'][self::BK] ?? null;

        return $v === null || $v <= 0 ? null : (float) $v;
    }

    /** Nilai nutrisi bahan pada basis yang diminta (null bila tidak tersedia). */
    public static function nilaiBasis(array $bahan, string $kode, string $basis): ?float
    {
        $bk = self::bk($bahan);
        if ($kode === self::BK) {
            return $basis === 'DM' ? 100.0 : $bk;
        }
        $v = $bahan['nilai'][$kode] ?? null;
        if ($v === null) {
            return null;
        }
        $v = (float) $v;
        $asal = $bahan['basis'] ?? 'AF';
        if ($asal === $basis) {
            return $v;
        }
        if ($bk === null) {
            return null;
        }

        return $asal === 'AF' ? $v / ($bk / 100) : $v * ($bk / 100);
    }

    /** Harga per kg pada basis (Rp/kg as-fed atau Rp/kg BK). */
    public static function hargaBasis(array $bahan, string $basis): float
    {
        $h = (float) ($bahan['harga'] ?? 0);
        if ($basis === 'AF') {
            return $h;
        }
        $bk = self::bk($bahan);

        return $bk ? $h / ($bk / 100) : $h;
    }

    public static function totalSatuan(string $satuan): array
    {
        // [faktor pembagi terhadap nilai per kg, satuan total]
        $s = strtolower(trim($satuan));

        return match (true) {
            $s === '%' => [100.0, 'kg'],
            str_starts_with($s, 'kkal') || str_starts_with($s, 'kcal') => [1.0, 'kkal'],
            str_starts_with($s, 'mcal') => [1.0, 'Mcal'],
            str_starts_with($s, 'mj') => [1.0, 'MJ'],
            str_starts_with($s, 'mg') || $s === 'ppm' => [1.0, 'mg'],
            str_starts_with($s, 'g/kg') => [1.0, 'g'],
            str_starts_with($s, 'iu') => [1.0, 'IU'],
            default => [1.0, $satuan],
        };
    }

    /**
     * Evaluasi komposisi.
     *
     * @param  array  $snapshot  struktur dari SnapshotBuilder
     * @param  array<int|string,float>  $komposisi  bahan_id => persen pada basis snapshot
     */
    public function evaluate(array $snapshot, array $komposisi): array
    {
        $basis = $snapshot['basis'];
        $jumlahKg = (float) ($snapshot['jumlah_kg'] ?? 100);
        $bahanList = $snapshot['bahan'];
        $peringatan = [];

        $total = 0.0;
        foreach ($bahanList as $b) {
            $total += max(0.0, (float) ($komposisi[$b['id']] ?? 0));
        }

        // Proporsi AF & DM (dinormalisasi ke 100 untuk konversi basis).
        $massAf = [];
        $massDm = [];
        foreach ($bahanList as $b) {
            $p = max(0.0, (float) ($komposisi[$b['id']] ?? 0));
            $bk = self::bk($b) ?? 100.0;
            if ($basis === 'AF') {
                $massAf[$b['id']] = $p;
                $massDm[$b['id']] = $p * $bk / 100;
            } else {
                $massDm[$b['id']] = $p;
                $massAf[$b['id']] = $bk > 0 ? $p / ($bk / 100) : 0.0;
            }
        }
        $sumAf = array_sum($massAf);
        $sumDm = array_sum($massDm);

        // Bahan terpakai tanpa data BK (mis. data P3UB yang hanya as-fed):
        // konversi ke bahan kering tidak dapat dihitung, BUKAN diasumsikan.
        $tanpaBk = [];
        foreach ($bahanList as $b) {
            if (($komposisi[$b['id']] ?? 0) > self::TOL && self::bk($b) === null) {
                $tanpaBk[] = $b['nama'];
            }
        }
        $hilangPerBahan = [];
        $belumPerBahan = [];
        $bkDiketahui = $tanpaBk === [];
        if (! $bkDiketahui) {
            $peringatan[] = 'BK tidak tersedia untuk: '.implode(', ', $tanpaBk).' — nilai basis bahan kering (DM) tidak dapat dihitung.';
        }

        // BK ransum (as-fed).
        $bkRansum = $bkDiketahui ? ($sumAf > 0 ? $sumDm / $sumAf * 100 : 0.0) : null;

        // Baris bahan.
        $rowsBahan = [];
        $totalBiaya = 0.0;
        $biayaBasis = 0.0;
        foreach ($bahanList as $b) {
            $p = max(0.0, (float) ($komposisi[$b['id']] ?? 0));
            $pctAf = $sumAf > 0 ? $massAf[$b['id']] / $sumAf * 100 : 0.0;
            $pctDm = $sumDm > 0 ? $massDm[$b['id']] / $sumDm * 100 : 0.0;
            $berat = $pctAf / 100 * $jumlahKg;
            $biaya = $berat * (float) $b['harga'];
            $totalBiaya += $biaya;
            $biayaBasis += $p / 100 * self::hargaBasis($b, $basis);
            $rowsBahan[] = [
                'id' => $b['id'],
                'kode' => $b['kode'],
                'nama' => $b['nama'],
                'kategori' => $b['kategori'] ?? null,
                'persen' => $this->r($p),
                'persen_af' => $this->r($pctAf),
                'persen_bk' => $bkDiketahui ? $this->r($pctDm) : null,
                'berat_kg' => $this->r($berat),
                'harga_per_kg' => $this->r((float) $b['harga']),
                'biaya' => $this->r($biaya),
                'min' => $b['min'] ?? 0,
                'max' => $b['max'] ?? 100,
            ];
            if ($p > self::TOL || ($b['min'] ?? 0) > 0) {
                if ($p < ($b['min'] ?? 0) - 1e-4) {
                    $peringatan[] = "{$b['nama']} ({$this->r($p)}%) di bawah batas minimum penggunaan {$b['min']}%.";
                }
                if ($p > ($b['max'] ?? 100) + 1e-4) {
                    $peringatan[] = "{$b['nama']} ({$this->r($p)}%) melebihi batas maksimum penggunaan {$b['max']}%.";
                }
            }
        }

        if (abs($total - 100) > 1e-4) {
            $peringatan[] = 'Total komposisi '.$this->r($total).'% (harus tepat 100%).';
        }

        // Nutrisi.
        $kebutuhan = collect($snapshot['kebutuhan'] ?? [])->keyBy('kode');
        $rowsNutrisi = [];
        $memenuhi = $total > 0;
        foreach ($snapshot['nutrisi'] as $n) {
            $kode = $n['kode'];
            $nilaiBasis = 0.0;
            $hilang = [];
            $belumVerif = [];
            $sensitivitas = 0.0; // Σ|nilai bahan| → efek pembulatan komposisi (4 desimal %)
            foreach ($bahanList as $b) {
                $p = max(0.0, (float) ($komposisi[$b['id']] ?? 0));
                if ($p <= self::TOL) {
                    continue;
                }
                $v = self::nilaiBasis($b, $kode, $basis);
                if ($v === null) {
                    $hilang[] = $b['nama'];

                    continue;
                }
                if ($kode !== self::BK && isset($b['verifikasi'][$kode]) && ! $b['verifikasi'][$kode]) {
                    $belumVerif[] = $b['nama'];
                }
                $nilaiBasis += $p / 100 * $v;
                $sensitivitas += abs($v);
            }
            $tolBulat = $sensitivitas * 1e-6;

            if ($kode === self::BK) {
                $nilaiAf = $bkRansum;
                $nilaiDm = $bkDiketahui ? 100.0 : null;
                $nilaiBanding = $bkRansum; // BK dibandingkan sebagai % as-fed
            } elseif ($basis === 'AF') {
                $nilaiAf = $nilaiBasis;
                $nilaiDm = $bkRansum === null ? null : ($bkRansum > 0 ? $nilaiBasis / ($bkRansum / 100) : 0.0);
                $nilaiBanding = $nilaiAf;
            } else {
                $nilaiDm = $nilaiBasis;
                $nilaiAf = $nilaiBasis * $bkRansum / 100;
                $nilaiBanding = $nilaiDm;
            }

            [$pembagi, $satTotal] = self::totalSatuan($n['satuan']);
            $req = $kebutuhan->get($kode);
            $min = $req['min'] ?? null;
            $max = $req['max'] ?? null;
            $status = null;
            $selisih = null;
            if ($req && ($min !== null || $max !== null) && $nilaiBanding === null) {
                $memenuhi = false;
                $status = 'kurang';
                $peringatan[] = "Kebutuhan {$kode} tidak dapat diperiksa karena data BK bahan tidak lengkap.";
            } elseif ($req && ($min !== null || $max !== null)) {
                if ($min !== null && $nilaiBanding < $min - max($this->tol($min), $tolBulat)) {
                    $status = 'kurang';
                    $selisih = $nilaiBanding - $min;
                } elseif ($max !== null && $nilaiBanding > $max + max($this->tol($max), $tolBulat)) {
                    $status = 'lebih';
                    $selisih = $nilaiBanding - $max;
                } else {
                    $status = 'ok';
                    $selisih = 0.0;
                }
                if ($status !== 'ok') {
                    $memenuhi = false;
                }
                foreach ($hilang as $nb) {
                    $hilangPerBahan[$nb][] = $kode;
                }
                foreach ($belumVerif as $nb) {
                    $belumPerBahan[$nb][] = $kode;
                }
            }

            $rowsNutrisi[] = [
                'kode' => $kode,
                'nama' => $n['nama'],
                'satuan' => $n['satuan'],
                'nilai' => $this->rn($nilaiBanding),
                'nilai_af' => $this->rn($nilaiAf),
                'nilai_bk' => $this->rn($nilaiDm),
                'total' => $nilaiAf === null ? null : $this->r($nilaiAf * $jumlahKg / $pembagi),
                'satuan_total' => $satTotal,
                'min' => $min,
                'max' => $max,
                'status' => $status,
                'selisih' => $selisih === null ? null : $this->r($selisih),
                'lengkap' => $hilang === [],
                'tidak_tersedia' => $hilang,
            ];
        }

        $biayaAf = $jumlahKg > 0 ? $totalBiaya / $jumlahKg : 0.0;

        // Ringkas per bahan agar tidak menjadi satu peringatan per nutrisi.
        foreach ($hilangPerBahan as $nb => $kodes) {
            $peringatan[] = "Data tidak tersedia pada {$nb}: ".implode(', ', $kodes).' (dihitung 0, hasil tidak lengkap).';
        }
        if ($belumPerBahan) {
            $peringatan[] = 'Nilai nutrisi belum terverifikasi dipakai dari: '.implode('; ', array_map(
                fn ($nb, $kodes) => $nb.' ('.implode(', ', $kodes).')', array_keys($belumPerBahan), $belumPerBahan
            )).'.';
        }

        return [
            'basis' => $basis,
            'jumlah_kg' => $jumlahKg,
            'total_persen' => $this->r($total),
            'bk_ransum' => $this->rn($bkRansum),
            'bahan' => $rowsBahan,
            'nutrisi' => $rowsNutrisi,
            'biaya' => [
                'per_kg_af' => $this->r($biayaAf),
                'per_kg_bk' => $bkRansum === null ? null : $this->r($bkRansum > 0 ? $biayaAf / ($bkRansum / 100) : 0.0),
                'per_kg_basis' => $this->r($biayaBasis),
                'total' => $this->r($totalBiaya),
            ],
            'memenuhi' => $memenuhi && abs($total - 100) <= 1e-4,
            'peringatan' => array_values(array_unique($peringatan)),
        ];
    }

    private function tol(float $ref): float
    {
        return max(1e-4, abs($ref) * 1e-6);
    }

    private function rn(?float $v): ?float
    {
        return $v === null ? null : $this->r($v);
    }

    private function r(float $v): float
    {
        $v = round($v, 4);

        return $v == 0.0 ? 0.0 : $v;
    }
}
