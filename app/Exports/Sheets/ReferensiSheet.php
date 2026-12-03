<?php

namespace App\Exports\Sheets;

class ReferensiSheet extends BaseSheet
{
    public function title(): string
    {
        return 'Referensi & Data';
    }

    public function array(): array
    {
        $s = $this->f->snapshot_data;
        $rows = $this->header('Sumber Data Ilmiah (snapshot)');
        $rows[] = ['Kode', 'Sitasi', 'Terverifikasi'];
        foreach ($s['referensi'] ?? [] as $r) {
            $rows[] = [$r['kode'], $r['sitasi'], $r['terverifikasi'] ? 'Ya' : 'Belum'];
        }
        $rows[] = [];
        $kodes = array_column($s['nutrisi'], 'kode');
        $rows[] = array_merge(['Bahan', 'Basis', 'Harga (Rp/kg)'], $kodes);
        foreach ($s['bahan'] as $b) {
            $rows[] = array_merge([$b['nama'], $b['basis'], $b['harga']], array_map(fn ($k) => $b['nilai'][$k] ?? 'n/a', $kodes));
        }

        return $rows;
    }
}
