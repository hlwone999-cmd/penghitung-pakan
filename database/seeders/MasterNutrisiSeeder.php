<?php

namespace Database\Seeders;

use App\Models\KategoriBahan;
use App\Models\Nutrisi;
use Illuminate\Database\Seeder;

class MasterNutrisiSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = [
            ['kode' => 'hijauan', 'nama' => 'Sumber Hijauan', 'deskripsi' => 'Rumput, legum, limbah pertanian berserat tinggi.'],
            ['kode' => 'energi', 'nama' => 'Sumber Energi', 'deskripsi' => 'Bahan dengan PK < 20% dan SK < 18% (biji-bijian, hasil ikutan penggilingan, minyak).'],
            ['kode' => 'protein', 'nama' => 'Sumber Protein', 'deskripsi' => 'Bahan dengan PK ≥ 20% (bungkil, tepung hewani).'],
            ['kode' => 'mineral', 'nama' => 'Sumber Mineral', 'deskripsi' => 'Sumber Ca, P, Na, Cl.'],
            ['kode' => 'asam_amino', 'nama' => 'Asam Amino Sintetis', 'deskripsi' => 'Lisin, metionin, dsb.'],
            ['kode' => 'tambahan', 'nama' => 'Bahan Tambahan / Lainnya', 'deskripsi' => 'NPN, premix, feed additive.'],
        ];
        foreach ($kategori as $i => $k) {
            KategoriBahan::updateOrCreate(['kode' => $k['kode']], $k + ['urutan' => $i + 1]);
        }

        $nutrisi = [
            ['BK', 'Bahan Kering', '%', 'Selalu dinyatakan sebagai % bahan segar (as-fed); dasar konversi As-Fed ↔ Dry Matter.'],
            ['PK', 'Protein Kasar', '%', 'N × 6,25.'],
            ['EM', 'Energi Metabolis', 'kkal/kg', 'Untuk unggas: EMn (AMEn).'],
            ['TDN', 'Total Digestible Nutrients', '%', 'Terutama untuk ruminansia.'],
            ['SK', 'Serat Kasar', '%', null],
            ['LK', 'Lemak Kasar', '%', 'Ekstrak eter.'],
            ['ABU', 'Abu', '%', null],
            ['CA', 'Kalsium', '%', null],
            ['P', 'Fosfor total', '%', null],
            ['PAV', 'Fosfor tersedia', '%', 'Non-phytate P (unggas).'],
            ['LYS', 'Lisin', '%', 'Lisin total.'],
            ['MET', 'Metionin', '%', 'Metionin total.'],
            ['NDF', 'Neutral Detergent Fiber', '%', 'Dinding sel.'],
            ['ADF', 'Acid Detergent Fiber', '%', 'Selulosa + lignin.'],
            // Atribut tambahan (dipakai data P3UB)
            ['NA', 'Natrium', '%', null],
            ['K', 'Kalium', '%', null],
            ['CL', 'Klorin', '%', null],
            ['MN', 'Mangan', 'ppm', 'mg/kg.'],
            ['ZN', 'Seng', 'ppm', 'mg/kg.'],
            ['ARG', 'Arginin', '%', null],
            ['CYS', 'Sistin', '%', null],
            ['GLY', 'Glisin', '%', null],
            ['HIS', 'Histidin', '%', null],
            ['ILE', 'Isoleusin', '%', null],
            ['LEU', 'Leusin', '%', null],
            ['PHE', 'Fenilalanin', '%', null],
            ['THR', 'Treonin', '%', null],
            ['TRP', 'Triptofan', '%', null],
            ['TYR', 'Tirosin', '%', null],
            ['VAL', 'Valin', '%', null],
        ];
        foreach ($nutrisi as $i => [$kode, $nama, $satuan, $desk]) {
            Nutrisi::updateOrCreate(['kode' => $kode], ['nama' => $nama, 'satuan' => $satuan, 'urutan' => $i + 1, 'deskripsi' => $desk]);
        }
    }
}
