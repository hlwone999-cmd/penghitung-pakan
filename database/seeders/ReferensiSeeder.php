<?php

namespace Database\Seeders;

use App\Models\Referensi;
use Illuminate\Database\Seeder;

class ReferensiSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['kode' => 'NRC1994', 'judul' => 'Nutrient Requirements of Poultry: Ninth Revised Edition', 'penulis' => 'National Research Council', 'penerbit' => 'National Academy Press, Washington, DC', 'tahun' => 1994, 'jenis' => 'buku', 'doi' => '10.17226/2114', 'url' => 'https://doi.org/10.17226/2114', 'terverifikasi' => true],
            ['kode' => 'NRC2001', 'judul' => 'Nutrient Requirements of Dairy Cattle: Seventh Revised Edition', 'penulis' => 'National Research Council', 'penerbit' => 'National Academy Press, Washington, DC', 'tahun' => 2001, 'jenis' => 'buku', 'doi' => '10.17226/9825', 'url' => 'https://doi.org/10.17226/9825', 'terverifikasi' => true],
            ['kode' => 'NASEM2016', 'judul' => 'Nutrient Requirements of Beef Cattle: Eighth Revised Edition', 'penulis' => 'National Academies of Sciences, Engineering, and Medicine', 'penerbit' => 'The National Academies Press, Washington, DC', 'tahun' => 2016, 'jenis' => 'buku', 'doi' => '10.17226/19014', 'url' => 'https://doi.org/10.17226/19014', 'terverifikasi' => true],
            ['kode' => 'KEARL1982', 'judul' => 'Nutrient Requirements of Ruminants in Developing Countries', 'penulis' => 'Kearl, L.C.', 'penerbit' => 'International Feedstuffs Institute, Utah State University, Logan', 'tahun' => 1982, 'jenis' => 'buku', 'terverifikasi' => true],
            ['kode' => 'HARTADI1997', 'judul' => 'Tabel Komposisi Pakan untuk Indonesia (Cetakan ke-4)', 'penulis' => 'Hartadi, H., S. Reksohadiprodjo, A.D. Tillman', 'penerbit' => 'Gadjah Mada University Press, Yogyakarta', 'tahun' => 1997, 'jenis' => 'buku', 'terverifikasi' => true],
            ['kode' => 'FEEDIPEDIA', 'judul' => 'Feedipedia – Animal Feed Resources Information System', 'penulis' => 'Heuzé, V., G. Tran, et al. (INRAE, CIRAD, AFZ, FAO)', 'penerbit' => 'INRAE–CIRAD–AFZ–FAO', 'tahun' => 2024, 'jenis' => 'database', 'url' => 'https://www.feedipedia.org', 'terverifikasi' => true],
            ['kode' => 'SNI-BROILER', 'judul' => 'SNI 8173:2015 Pakan ayam ras pedaging (broiler) – Bagian 1–3', 'penulis' => 'Badan Standardisasi Nasional', 'penerbit' => 'BSN, Jakarta', 'tahun' => 2015, 'jenis' => 'sni', 'url' => 'https://bsn.go.id', 'terverifikasi' => false, 'catatan' => 'Nomor bagian & nilai batas harus dicek ulang ke dokumen SNI asli sebelum dijadikan acuan.'],
            ['kode' => 'PRAKTIS', 'judul' => 'Batas praktis penggunaan / formulasi (asumsi kelompok)', 'penulis' => 'Kelompok 7 Praktikum MNP UB', 'tahun' => 2026, 'jenis' => 'lainnya', 'terverifikasi' => false, 'catatan' => 'Batas praktis yang belum didukung referensi primer. Tidak dijadikan acuan utama.'],
        ];

        foreach ($data as $row) {
            Referensi::updateOrCreate(['kode' => $row['kode']], $row);
        }
    }
}
