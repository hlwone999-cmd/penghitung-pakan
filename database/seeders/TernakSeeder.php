<?php

namespace Database\Seeders;

use App\Models\FaseProduksi;
use App\Models\KebutuhanNutrisi;
use App\Models\Nutrisi;
use App\Models\Referensi;
use App\Models\Ternak;
use Illuminate\Database\Seeder;

/**
 * Jenis ternak, fase produksi, dan kebutuhan nutrisinya.
 * Ruminansia: kebutuhan dalam basis bahan kering (DM).
 * Unggas: kebutuhan dalam basis as-fed (NRC 1994, asumsi BK ransum ±90%).
 * Format kebutuhan: kode => [min, max, referensi, terverifikasi]
 */
class TernakSeeder extends Seeder
{
    public static function data(): array
    {
        return [
            [
                'kode' => 'BROILER', 'nama' => 'Ayam Ras Pedaging (Broiler)', 'jenis' => 'non_ruminansia', 'basis' => 'AF',
                'desk' => 'Kebutuhan NRC (1994) untuk broiler; batas SK & LK mengacu SNI (perlu verifikasi).',
                'fase' => [
                    ['Starter (0–3 minggu)', 'Masa awal', null, [
                        'EM' => [3200, 3300, 'NRC1994', true], 'PK' => [23.0, null, 'NRC1994', true], 'CA' => [1.00, 1.20, 'NRC1994', true],
                        'PAV' => [0.45, null, 'NRC1994', true], 'LYS' => [1.10, null, 'NRC1994', true], 'MET' => [0.50, null, 'NRC1994', true],
                        'SK' => [null, 5.0, 'SNI-BROILER', false], 'LK' => [null, 7.0, 'SNI-BROILER', false],
                    ]],
                    ['Grower (3–6 minggu)', 'Masa pertumbuhan', null, [
                        'EM' => [3200, 3300, 'NRC1994', true], 'PK' => [20.0, null, 'NRC1994', true], 'CA' => [0.90, 1.10, 'NRC1994', true],
                        'PAV' => [0.35, null, 'NRC1994', true], 'LYS' => [1.00, null, 'NRC1994', true], 'MET' => [0.38, null, 'NRC1994', true],
                        'SK' => [null, 6.0, 'SNI-BROILER', false], 'LK' => [null, 8.0, 'SNI-BROILER', false],
                    ]],
                    ['Finisher (6–8 minggu)', 'Masa akhir', null, [
                        'EM' => [3200, 3300, 'NRC1994', true], 'PK' => [18.0, null, 'NRC1994', true], 'CA' => [0.80, 1.00, 'NRC1994', true],
                        'PAV' => [0.30, null, 'NRC1994', true], 'LYS' => [0.85, null, 'NRC1994', true], 'MET' => [0.32, null, 'NRC1994', true],
                        'SK' => [null, 6.0, 'SNI-BROILER', false], 'LK' => [null, 8.0, 'SNI-BROILER', false],
                    ]],
                ],
            ],
            [
                'kode' => 'LAYER', 'nama' => 'Ayam Ras Petelur (Layer)', 'jenis' => 'non_ruminansia', 'basis' => 'AF',
                'desk' => 'Ayam petelur tipe putih (NRC 1994).',
                'fase' => [
                    ['Grower (6–12 minggu)', 'Pullet', null, [
                        'EM' => [2850, 3000, 'NRC1994', true], 'PK' => [16.0, null, 'NRC1994', true], 'CA' => [0.80, 1.10, 'NRC1994', true],
                        'PAV' => [0.35, null, 'NRC1994', true], 'LYS' => [0.70, null, 'NRC1994', true], 'MET' => [0.25, null, 'NRC1994', true],
                        'SK' => [null, 7.0, 'PRAKTIS', false],
                    ]],
                    ['Layer Produksi (konsumsi 100 g/hari)', 'Masa bertelur', null, [
                        'EM' => [2900, 3000, 'NRC1994', true], 'PK' => [15.0, null, 'NRC1994', true], 'CA' => [3.25, 4.20, 'NRC1994', true],
                        'PAV' => [0.25, null, 'NRC1994', true], 'LYS' => [0.69, null, 'NRC1994', true], 'MET' => [0.30, null, 'NRC1994', true],
                        'SK' => [null, 7.0, 'PRAKTIS', false],
                    ]],
                ],
            ],
            [
                'kode' => 'SAPI-PERAH', 'nama' => 'Sapi Perah (FH)', 'jenis' => 'ruminansia', 'basis' => 'DM',
                'desk' => 'Kebutuhan dalam % bahan kering ransum total (hijauan + konsentrat).',
                'fase' => [
                    ['Dara (BB 300 kg, PBB 0,7 kg/hari)', 'Sapi dara', 7.0, [
                        'PK' => [13.0, null, 'NRC2001', false], 'TDN' => [63.0, null, 'NRC2001', false],
                        'CA' => [0.41, null, 'NRC2001', false], 'P' => [0.28, null, 'NRC2001', false],
                        'NDF' => [30.0, null, 'NRC2001', false], 'LK' => [null, 6.0, 'PRAKTIS', false],
                    ]],
                    ['Laktasi (BB 450 kg, susu 15 kg/hari, lemak 4%)', 'Laktasi', 14.5, [
                        'PK' => [15.0, null, 'NRC2001', false], 'TDN' => [65.0, null, 'NRC2001', false],
                        'CA' => [0.60, null, 'NRC2001', false], 'P' => [0.38, null, 'NRC2001', false],
                        'NDF' => [25.0, null, 'NRC2001', true], 'ADF' => [17.0, null, 'NRC2001', true],
                        'LK' => [null, 6.0, 'PRAKTIS', false],
                    ]],
                ],
            ],
            [
                'kode' => 'SAPI-POTONG', 'nama' => 'Sapi Potong (Penggemukan)', 'jenis' => 'ruminansia', 'basis' => 'DM',
                'desk' => 'Sapi bakalan penggemukan; kebutuhan dalam % BK ransum total.',
                'fase' => [
                    ['Penggemukan (BB 300 kg, PBB 1,0 kg/hari)', 'Fattening', 7.5, [
                        'PK' => [12.0, null, 'KEARL1982', false], 'TDN' => [68.0, null, 'KEARL1982', false],
                        'CA' => [0.40, null, 'KEARL1982', false], 'P' => [0.25, null, 'KEARL1982', false],
                        'NDF' => [20.0, null, 'PRAKTIS', false], 'LK' => [null, 6.0, 'PRAKTIS', false],
                    ]],
                ],
            ],
        ];
    }

    public function run(): void
    {
        $nutrisi = Nutrisi::pluck('id', 'kode');
        $ref = Referensi::pluck('id', 'kode');

        foreach (self::data() as $t) {
            $ternak = Ternak::updateOrCreate(['kode' => $t['kode']], [
                'nama' => $t['nama'], 'jenis_ternak' => $t['jenis'], 'basis_kebutuhan' => $t['basis'], 'deskripsi' => $t['desk'],
            ]);
            foreach ($t['fase'] as $i => [$nama, $ket, $dmi, $req]) {
                $fase = FaseProduksi::updateOrCreate(['ternak_id' => $ternak->id, 'nama_fase' => $nama], [
                    'keterangan' => $ket, 'konsumsi_bk_kg' => $dmi, 'urutan' => $i + 1,
                ]);
                foreach ($req as $kode => [$min, $max, $refKode, $verif]) {
                    KebutuhanNutrisi::updateOrCreate(['fase_id' => $fase->id, 'nutrisi_id' => $nutrisi[$kode]], [
                        'ternak_id' => $ternak->id, 'min_nilai' => $min, 'max_nilai' => $max,
                        'referensi_id' => $ref[$refKode] ?? null, 'sumber' => $refKode, 'terverifikasi' => $verif,
                    ]);
                }
            }
        }
    }
}
