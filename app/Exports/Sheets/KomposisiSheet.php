<?php

namespace App\Exports\Sheets;

class KomposisiSheet extends BaseSheet
{
    public function title(): string
    {
        return 'Komposisi';
    }

    public function array(): array
    {
        $e = $this->eval();
        $basis = $e['basis'] ?? 'AF';
        $rows = $this->header('Komposisi Bahan');
        $rows[] = ['Kode', 'Bahan', 'Kategori', "% ({$basis})", '% As-Fed', '% BK', 'Berat (kg AF)', 'Harga (Rp/kg AF)', 'Biaya (Rp)', 'Batas min %', 'Batas maks %'];
        foreach ($e['bahan'] ?? [] as $b) {
            if ($b['persen'] <= 0) {
                continue;
            }
            $rows[] = [$b['kode'], $b['nama'], $b['kategori'], $b['persen'], $b['persen_af'], $b['persen_bk'], $b['berat_kg'], $b['harga_per_kg'], $b['biaya'], $b['min'], $b['max']];
        }
        $rows[] = ['', 'TOTAL', '', $e['total_persen'] ?? null, 100, 100, $e['jumlah_kg'] ?? null, '', $e['biaya']['total'] ?? null];

        return $rows;
    }
}
