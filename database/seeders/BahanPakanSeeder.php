<?php

namespace Database\Seeders;

use App\Models\BahanPakan;
use App\Models\KategoriBahan;
use App\Models\KomposisiNutrisiBahan;
use App\Models\Nutrisi;
use App\Models\Referensi;
use Illuminate\Database\Seeder;

/**
 * 25 bahan pakan awal (≥ 20 sesuai ketentuan) dalam 6 kategori.
 *
 * Catatan data:
 * - 'basis' menunjukkan basis nilai sebagaimana tercantum di sumber
 *   (AF = as-fed / seperti diberikan, DM = bahan kering). BK selalu % as-fed.
 * - Nutrisi yang tidak tersedia di sumber TIDAK diisi (bukan nol). Nilai 0
 *   hanya dipakai bila bahan memang tidak mengandung nutrisi tsb (mis. PK kapur).
 * - 'verif' = true hanya untuk data yang telah dicocokkan dengan sumber; data
 *   lain ditandai "belum terverifikasi" dan harus dicek ke dokumen asli.
 * - Harga adalah harga ilustrasi (Rp/kg as-fed) dan dapat diubah di workspace.
 */
class BahanPakanSeeder extends Seeder
{
    public static function data(): array
    {
        return [
            // ---------------- HIJAUAN (nilai basis DM) ----------------
            ['kode' => 'HJ-01', 'nama' => 'Rumput Gajah', 'latin' => 'Pennisetum purpureum', 'kat' => 'hijauan', 'ref' => 'FEEDIPEDIA', 'basis' => 'DM', 'harga' => 500, 'max' => 100, 'verif' => false,
                'v' => ['BK' => 18.0, 'PK' => 9.0, 'TDN' => 52.0, 'SK' => 32.0, 'LK' => 2.0, 'ABU' => 13.0, 'CA' => 0.48, 'P' => 0.31, 'NDF' => 67.0, 'ADF' => 40.0],
                'desk' => 'Hijauan segar umur potong ±45–60 hari. Komposisi sangat dipengaruhi umur potong.'],
            ['kode' => 'HJ-02', 'nama' => 'Jerami Padi', 'latin' => 'Oryza sativa (straw)', 'kat' => 'hijauan', 'ref' => 'HARTADI1997', 'basis' => 'DM', 'harga' => 600, 'max' => 40, 'verif' => false,
                'v' => ['BK' => 86.0, 'PK' => 4.5, 'TDN' => 40.0, 'SK' => 33.0, 'LK' => 1.4, 'ABU' => 17.0, 'CA' => 0.25, 'P' => 0.08, 'NDF' => 72.0, 'ADF' => 49.0],
                'desk' => 'Limbah pertanian, kualitas rendah; tinggi silika.'],
            ['kode' => 'HJ-03', 'nama' => 'Tebon Jagung', 'latin' => 'Zea mays (whole plant, fresh)', 'kat' => 'hijauan', 'ref' => 'HARTADI1997', 'basis' => 'DM', 'harga' => 700, 'max' => 100, 'verif' => false,
                'v' => ['BK' => 25.0, 'PK' => 8.0, 'TDN' => 63.0, 'SK' => 27.0, 'LK' => 2.0, 'ABU' => 7.0, 'CA' => 0.30, 'P' => 0.20, 'NDF' => 55.0, 'ADF' => 32.0],
                'desk' => 'Tanaman jagung muda utuh (segar).'],
            ['kode' => 'HJ-04', 'nama' => 'Daun Gamal', 'latin' => 'Gliricidia sepium', 'kat' => 'hijauan', 'ref' => 'FEEDIPEDIA', 'basis' => 'DM', 'harga' => 600, 'max' => 30, 'verif' => false,
                'v' => ['BK' => 25.0, 'PK' => 23.0, 'TDN' => 65.0, 'SK' => 15.0, 'LK' => 4.0, 'ABU' => 9.0, 'CA' => 1.40, 'P' => 0.24, 'NDF' => 40.0, 'ADF' => 25.0],
                'desk' => 'Legum pohon; mengandung kumarin, batasi penggunaan.'],
            ['kode' => 'HJ-05', 'nama' => 'Daun Lamtoro', 'latin' => 'Leucaena leucocephala', 'kat' => 'hijauan', 'ref' => 'FEEDIPEDIA', 'basis' => 'DM', 'harga' => 800, 'max' => 30, 'verif' => false,
                'v' => ['BK' => 30.0, 'PK' => 24.0, 'TDN' => 70.0, 'SK' => 15.0, 'LK' => 4.5, 'ABU' => 9.0, 'CA' => 1.60, 'P' => 0.22, 'NDF' => 38.0, 'ADF' => 22.0],
                'desk' => 'Legum pohon; mengandung mimosin, batasi ≤ 30% BK ransum.'],

            // ---------------- SUMBER ENERGI ----------------
            ['kode' => 'EN-01', 'nama' => 'Jagung Kuning Giling', 'latin' => 'Zea mays', 'kat' => 'energi', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 6000, 'max' => 70, 'verif' => true,
                'v' => ['BK' => 89.0, 'PK' => 8.5, 'EM' => 3350, 'TDN' => 81.0, 'SK' => 2.2, 'LK' => 3.8, 'ABU' => 1.3, 'CA' => 0.02, 'P' => 0.28, 'PAV' => 0.08, 'LYS' => 0.26, 'MET' => 0.18, 'NDF' => 9.6, 'ADF' => 2.8],
                'ref_nutrisi' => ['TDN' => 'HARTADI1997', 'NDF' => 'NRC2001', 'ADF' => 'NRC2001'],
                'desk' => 'Sumber energi utama ransum unggas.'],
            ['kode' => 'EN-02', 'nama' => 'Dedak Padi', 'latin' => 'Oryza sativa (bran)', 'kat' => 'energi', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 4000, 'max' => 30, 'verif' => false,
                'v' => ['BK' => 91.0, 'PK' => 12.9, 'EM' => 2980, 'TDN' => 68.0, 'SK' => 11.4, 'LK' => 13.0, 'ABU' => 10.0, 'CA' => 0.07, 'P' => 1.50, 'PAV' => 0.22, 'LYS' => 0.57, 'MET' => 0.26, 'NDF' => 21.0, 'ADF' => 13.0],
                'ref_nutrisi' => ['TDN' => 'HARTADI1997'],
                'desk' => 'Kualitas dedak lokal sangat bervariasi (kontaminasi sekam); periksa ulang nilai EM.'],
            ['kode' => 'EN-03', 'nama' => 'Pollard', 'latin' => 'Triticum aestivum (middlings)', 'kat' => 'energi', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 5000, 'max' => 30, 'verif' => false,
                'v' => ['BK' => 89.0, 'PK' => 16.0, 'EM' => 1800, 'TDN' => 69.0, 'SK' => 7.5, 'LK' => 4.2, 'ABU' => 4.6, 'CA' => 0.12, 'P' => 0.85, 'PAV' => 0.30, 'LYS' => 0.60, 'MET' => 0.20, 'NDF' => 32.0, 'ADF' => 10.0],
                'desk' => 'Hasil ikutan penggilingan gandum.'],
            ['kode' => 'EN-04', 'nama' => 'Onggok Kering', 'latin' => 'Manihot esculenta (pulp)', 'kat' => 'energi', 'ref' => 'FEEDIPEDIA', 'basis' => 'DM', 'harga' => 2500, 'max' => 20, 'verif' => false,
                'v' => ['BK' => 87.0, 'PK' => 2.2, 'TDN' => 76.0, 'SK' => 15.5, 'LK' => 0.6, 'ABU' => 3.6, 'CA' => 0.30, 'P' => 0.04, 'NDF' => 40.0, 'ADF' => 22.0],
                'desk' => 'Limbah tapioka; EM unggas tidak tersedia di sumber → dibiarkan kosong (bukan nol).'],
            ['kode' => 'EN-05', 'nama' => 'Molases (Tetes Tebu)', 'latin' => 'Saccharum officinarum', 'kat' => 'energi', 'ref' => 'FEEDIPEDIA', 'basis' => 'DM', 'harga' => 3500, 'max' => 10, 'verif' => false,
                'v' => ['BK' => 74.0, 'PK' => 5.8, 'TDN' => 72.0, 'LK' => 0.2, 'ABU' => 13.3, 'CA' => 1.00, 'P' => 0.10],
                'desk' => 'Sumber energi mudah larut & perekat; batasi ≤ 10%.'],
            ['kode' => 'EN-06', 'nama' => 'Minyak Nabati (Sawit)', 'latin' => 'Elaeis guineensis (oil)', 'kat' => 'energi', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 16000, 'max' => 5, 'verif' => true,
                'v' => ['BK' => 99.0, 'PK' => 0, 'EM' => 8800, 'SK' => 0, 'LK' => 99.0, 'ABU' => 0, 'CA' => 0, 'P' => 0],
                'desk' => 'Penambah energi ransum unggas; batasi ≤ 5%.'],

            // ---------------- SUMBER PROTEIN ----------------
            ['kode' => 'PR-01', 'nama' => 'Bungkil Kedelai (SBM 44%)', 'latin' => 'Glycine max (meal)', 'kat' => 'protein', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 9500, 'max' => 40, 'verif' => true,
                'v' => ['BK' => 89.0, 'PK' => 44.0, 'EM' => 2230, 'TDN' => 75.0, 'SK' => 7.0, 'LK' => 0.8, 'ABU' => 6.0, 'CA' => 0.29, 'P' => 0.65, 'PAV' => 0.27, 'LYS' => 2.69, 'MET' => 0.62, 'NDF' => 13.3, 'ADF' => 8.9],
                'ref_nutrisi' => ['TDN' => 'HARTADI1997', 'NDF' => 'NRC2001', 'ADF' => 'NRC2001'],
                'desk' => 'Sumber protein nabati utama.'],
            ['kode' => 'PR-02', 'nama' => 'Tepung Ikan', 'latin' => 'Fish meal', 'kat' => 'protein', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 14000, 'max' => 10, 'verif' => true,
                'v' => ['BK' => 92.0, 'PK' => 62.0, 'EM' => 2820, 'SK' => 0.7, 'LK' => 9.4, 'ABU' => 19.0, 'CA' => 5.21, 'P' => 3.04, 'PAV' => 3.04, 'LYS' => 4.81, 'MET' => 1.77],
                'desk' => 'Nilai mengacu tepung ikan menhaden (NRC 1994); tepung ikan lokal bervariasi.'],
            ['kode' => 'PR-03', 'nama' => 'Meat Bone Meal (MBM)', 'latin' => 'Meat and bone meal', 'kat' => 'protein', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 10000, 'max' => 8, 'verif' => false,
                'v' => ['BK' => 93.0, 'PK' => 50.4, 'EM' => 2150, 'SK' => 2.8, 'LK' => 10.0, 'ABU' => 29.0, 'CA' => 10.3, 'P' => 5.10, 'PAV' => 5.10, 'LYS' => 2.60, 'MET' => 0.67],
                'desk' => 'Tidak untuk ruminansia (regulasi BSE).'],
            ['kode' => 'PR-04', 'nama' => 'Corn Gluten Meal (CGM 60%)', 'latin' => 'Zea mays (gluten meal)', 'kat' => 'protein', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 15000, 'max' => 10, 'verif' => false,
                'v' => ['BK' => 90.0, 'PK' => 62.0, 'EM' => 3720, 'SK' => 2.0, 'LK' => 2.5, 'ABU' => 1.8, 'CA' => 0.05, 'P' => 0.48, 'PAV' => 0.15, 'LYS' => 1.03, 'MET' => 1.43],
                'desk' => 'Tinggi metionin & xantofil, rendah lisin.'],
            ['kode' => 'PR-05', 'nama' => 'Bungkil Kelapa', 'latin' => 'Cocos nucifera (meal)', 'kat' => 'protein', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 4500, 'max' => 25, 'verif' => false,
                'v' => ['BK' => 92.0, 'PK' => 21.5, 'EM' => 1525, 'TDN' => 70.0, 'SK' => 12.0, 'LK' => 6.4, 'ABU' => 6.5, 'CA' => 0.17, 'P' => 0.62, 'PAV' => 0.20, 'LYS' => 0.54, 'MET' => 0.33, 'NDF' => 51.0, 'ADF' => 26.0],
                'ref_nutrisi' => ['TDN' => 'HARTADI1997', 'NDF' => 'FEEDIPEDIA', 'ADF' => 'FEEDIPEDIA'],
                'desk' => 'Mudah tengik bila disimpan lama.'],
            ['kode' => 'PR-06', 'nama' => 'Bungkil Inti Sawit (BIS)', 'latin' => 'Elaeis guineensis (kernel meal)', 'kat' => 'protein', 'ref' => 'FEEDIPEDIA', 'basis' => 'DM', 'harga' => 2500, 'max' => 25, 'verif' => false,
                'v' => ['BK' => 91.0, 'PK' => 16.5, 'TDN' => 70.0, 'SK' => 18.0, 'LK' => 8.0, 'ABU' => 4.4, 'CA' => 0.27, 'P' => 0.60, 'LYS' => 0.55, 'MET' => 0.30, 'NDF' => 70.0, 'ADF' => 44.0],
                'desk' => 'PK < 20% sehingga secara teknis sumber energi-serat; ditempatkan di protein mengikuti kebiasaan lapang. EM unggas tidak diisi.'],
            ['kode' => 'PR-07', 'nama' => 'Ampas Tahu (segar)', 'latin' => 'Glycine max (tofu residue)', 'kat' => 'protein', 'ref' => 'HARTADI1997', 'basis' => 'DM', 'harga' => 800, 'max' => 40, 'verif' => false,
                'v' => ['BK' => 15.0, 'PK' => 26.0, 'TDN' => 78.0, 'SK' => 18.0, 'LK' => 9.0, 'ABU' => 4.0, 'CA' => 0.40, 'P' => 0.30, 'NDF' => 52.0],
                'desk' => 'Limbah industri tahu, kadar air tinggi, cepat basi.'],

            // ---------------- SUMBER MINERAL ----------------
            ['kode' => 'MN-01', 'nama' => 'Tepung Batu Kapur (CaCO₃)', 'latin' => 'Limestone', 'kat' => 'mineral', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 1500, 'max' => 10, 'verif' => true,
                'v' => ['BK' => 99.0, 'PK' => 0, 'EM' => 0, 'TDN' => 0, 'SK' => 0, 'LK' => 0, 'ABU' => 96.0, 'CA' => 38.0, 'P' => 0.02, 'PAV' => 0.02, 'LYS' => 0, 'MET' => 0],
                'desk' => 'Sumber kalsium utama, terutama ayam petelur.'],
            ['kode' => 'MN-02', 'nama' => 'Dikalsium Fosfat (DCP)', 'latin' => 'CaHPO₄', 'kat' => 'mineral', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 12000, 'max' => 3, 'verif' => true,
                'v' => ['BK' => 97.0, 'PK' => 0, 'EM' => 0, 'TDN' => 0, 'SK' => 0, 'LK' => 0, 'ABU' => 90.0, 'CA' => 22.0, 'P' => 18.65, 'PAV' => 18.65, 'LYS' => 0, 'MET' => 0],
                'desk' => 'Sumber fosfor tersedia.'],
            ['kode' => 'MN-03', 'nama' => 'Garam Dapur (NaCl)', 'latin' => 'Sodium chloride', 'kat' => 'mineral', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 3000, 'max' => 0.5, 'verif' => true,
                'v' => ['BK' => 99.5, 'PK' => 0, 'EM' => 0, 'TDN' => 0, 'SK' => 0, 'LK' => 0, 'ABU' => 99.0, 'CA' => 0, 'P' => 0, 'LYS' => 0, 'MET' => 0],
                'desk' => 'Sumber Na & Cl; Na 39,3%, Cl 60,7%.'],

            // ---------------- ASAM AMINO ----------------
            ['kode' => 'AA-01', 'nama' => 'L-Lisin HCl 78,8%', 'latin' => 'L-Lysine monohydrochloride', 'kat' => 'asam_amino', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 30000, 'max' => 0.5, 'verif' => true,
                'v' => ['BK' => 99.0, 'PK' => 95.8, 'SK' => 0, 'LK' => 0, 'CA' => 0, 'P' => 0, 'LYS' => 78.8, 'MET' => 0],
                'desk' => 'Asam amino sintetis; kandungan lisin 78,8%.'],
            ['kode' => 'AA-02', 'nama' => 'DL-Metionin 99%', 'latin' => 'DL-Methionine', 'kat' => 'asam_amino', 'ref' => 'NRC1994', 'basis' => 'AF', 'harga' => 60000, 'max' => 0.5, 'verif' => true,
                'v' => ['BK' => 99.0, 'PK' => 58.7, 'SK' => 0, 'LK' => 0, 'CA' => 0, 'P' => 0, 'LYS' => 0, 'MET' => 99.0],
                'desk' => 'Asam amino sintetis.'],

            // ---------------- BAHAN TAMBAHAN ----------------
            ['kode' => 'TB-01', 'nama' => 'Urea (pakan)', 'latin' => 'CO(NH₂)₂', 'kat' => 'tambahan', 'ref' => 'NRC2001', 'basis' => 'AF', 'harga' => 7000, 'max' => 1, 'verif' => true,
                'v' => ['BK' => 99.0, 'PK' => 287.5, 'EM' => 0, 'TDN' => 0, 'SK' => 0, 'LK' => 0, 'ABU' => 0, 'CA' => 0, 'P' => 0],
                'desk' => 'NPN (46% N × 6,25). Hanya untuk ruminansia; batasi ≤ 1% BK ransum.'],
            ['kode' => 'TB-02', 'nama' => 'Premix Vitamin-Mineral', 'latin' => null, 'kat' => 'tambahan', 'ref' => 'PRAKTIS', 'basis' => 'AF', 'harga' => 25000, 'max' => 1, 'verif' => false,
                'v' => ['BK' => 95.0],
                'desk' => 'Komposisi tergantung merek; isi nilai sesuai label produk yang dipakai.'],
        ];
    }

    public function run(): void
    {
        $kategori = KategoriBahan::pluck('id', 'kode');
        $nutrisi = Nutrisi::pluck('id', 'kode');
        $ref = Referensi::pluck('id', 'kode');
        $tahun = Referensi::pluck('tahun', 'kode');

        foreach (self::data() as $d) {
            $bahan = BahanPakan::updateOrCreate(['kode' => $d['kode']], [
                'nama' => $d['nama'],
                'nama_latin' => $d['latin'],
                'kategori_id' => $kategori[$d['kat']],
                'referensi_id' => $ref[$d['ref']] ?? null,
                'sumber' => $d['ref'],
                'tahun' => $tahun[$d['ref']] ?? null,
                'satuan_default' => 'kg',
                'basis' => $d['basis'],
                'harga_per_kg' => $d['harga'],
                'batas_min_default' => 0,
                'batas_maks_default' => $d['max'],
                'deskripsi' => $d['desk'],
                'aktif' => true,
            ]);
            foreach ($d['v'] as $kode => $nilai) {
                $refKode = $d['ref_nutrisi'][$kode] ?? $d['ref'];
                KomposisiNutrisiBahan::updateOrCreate(
                    ['bahan_id' => $bahan->id, 'nutrisi_id' => $nutrisi[$kode]],
                    ['nilai' => $nilai, 'referensi_id' => $ref[$refKode] ?? null, 'sumber_ref' => $refKode, 'terverifikasi' => $d['verif']]
                );
            }
        }
    }
}
