<?php

namespace Tests\Unit;

use App\Services\Formulasi\NutrientCalculator;
use PHPUnit\Framework\TestCase;

class NutrientCalculatorTest extends TestCase
{
    private function snapshot(string $basis = 'AF'): array
    {
        return [
            'basis' => $basis,
            'jumlah_kg' => 100,
            'nutrisi' => [
                ['kode' => 'BK', 'nama' => 'Bahan Kering', 'satuan' => '%'],
                ['kode' => 'PK', 'nama' => 'Protein Kasar', 'satuan' => '%'],
                ['kode' => 'EM', 'nama' => 'Energi Metabolis', 'satuan' => 'kkal/kg'],
            ],
            'kebutuhan' => [
                ['kode' => 'PK', 'min' => 15.0, 'max' => null],
            ],
            'bahan' => [
                ['id' => 1, 'kode' => 'A', 'nama' => 'Jagung', 'basis' => 'AF', 'harga' => 6000, 'min' => 0, 'max' => 100,
                    'nilai' => ['BK' => 90, 'PK' => 9, 'EM' => 3300], 'verifikasi' => ['PK' => true, 'EM' => true]],
                ['id' => 2, 'kode' => 'B', 'nama' => 'Rumput', 'basis' => 'DM', 'harga' => 500, 'min' => 0, 'max' => 100,
                    'nilai' => ['BK' => 20, 'PK' => 10], 'verifikasi' => ['PK' => false]],
            ],
        ];
    }

    public function test_rumus_nutrisi_dan_biaya_basis_as_fed(): void
    {
        $s = $this->snapshot('AF');
        $s['bahan'][1]['basis'] = 'AF';
        $s['bahan'][1]['nilai']['PK'] = 2; // as-fed
        $r = (new NutrientCalculator)->evaluate($s, [1 => 60, 2 => 40]);

        $pk = collect($r['nutrisi'])->firstWhere('kode', 'PK');
        // Σ p_i × v_i = 0,6×9 + 0,4×2 = 6,2
        $this->assertEqualsWithDelta(6.2, $pk['nilai'], 1e-4);
        // Biaya = 0,6×6000 + 0,4×500 = 3800 Rp/kg
        $this->assertEqualsWithDelta(3800, $r['biaya']['per_kg_af'], 1e-4);
        $this->assertEqualsWithDelta(380000, $r['biaya']['total'], 1e-4);
        // BK ransum = 0,6×90 + 0,4×20 = 62
        $this->assertEqualsWithDelta(62, $r['bk_ransum'], 1e-4);
        // Konversi DM: 6,2 / 0,62 = 10
        $this->assertEqualsWithDelta(10, $pk['nilai_bk'], 1e-4);
        // Total PK batch 100 kg = 6,2 kg
        $this->assertEqualsWithDelta(6.2, $pk['total'], 1e-4);
        $this->assertSame('kurang', $pk['status']);
    }

    public function test_konversi_basis_bahan_kering(): void
    {
        $r = (new NutrientCalculator)->evaluate($this->snapshot('DM'), [1 => 50, 2 => 50]);
        $pk = collect($r['nutrisi'])->firstWhere('kode', 'PK');
        // PK jagung DM = 9/0,9 = 10 ; rumput DM = 10 -> 10
        $this->assertEqualsWithDelta(10, $pk['nilai'], 1e-4);
        // Proporsi AF: 50/0,9 : 50/0,2 -> 55,5556 : 250 -> jagung 18,1818 %
        $this->assertEqualsWithDelta(18.1818, $r['bahan'][0]['persen_af'], 1e-4);
        // Harga per kg BK = 0,5×6000/0,9 + 0,5×500/0,2 = 3333,3333 + 1250
        $this->assertEqualsWithDelta(4583.3333, $r['biaya']['per_kg_basis'], 1e-3);
        $this->assertEqualsWithDelta($r['biaya']['per_kg_basis'], $r['biaya']['per_kg_bk'], 1e-3);
    }

    public function test_nilai_tidak_tersedia_ditandai_bukan_diisi_nol(): void
    {
        $s = $this->snapshot('AF');
        $s['kebutuhan'][] = ['kode' => 'EM', 'min' => 2000, 'max' => null];
        $r = (new NutrientCalculator)->evaluate($s, [1 => 50, 2 => 50]);
        $em = collect($r['nutrisi'])->firstWhere('kode', 'EM');

        $this->assertFalse($em['lengkap']);
        $this->assertSame(['Rumput'], $em['tidak_tersedia']);
        $this->assertNotEmpty(array_filter($r['peringatan'], fn ($p) => str_contains($p, 'tidak tersedia pada') && str_contains($p, 'EM')));
        $this->assertNotEmpty(array_filter($r['peringatan'], fn ($p) => str_contains($p, 'belum terverifikasi') && str_contains($p, 'PK')));
    }

    public function test_total_bukan_100_tidak_memenuhi(): void
    {
        $r = (new NutrientCalculator)->evaluate($this->snapshot(), [1 => 30, 2 => 30]);
        $this->assertFalse($r['memenuhi']);
        $this->assertEqualsWithDelta(60, $r['total_persen'], 1e-9);
    }

    public function test_presisi_empat_desimal(): void
    {
        $r = (new NutrientCalculator)->evaluate($this->snapshot(), [1 => 33.33333, 2 => 66.66667]);
        foreach ($r['nutrisi'] as $n) {
            $this->assertSame(round($n['nilai'], 4), $n['nilai']);
        }
    }
}
