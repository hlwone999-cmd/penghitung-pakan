# FeedFormulation

Software formulasi ransum ternak (ruminansia & non-ruminansia) berbasis web — tugas **Praktikum Manajemen Nutrisi Presisi, Kelompok 7, Fakultas Peternakan Universitas Brawijaya**.

Dua mesin formulasi dalam satu workspace:

| Mesin | Keterangan |
|---|---|
| **Linear Programming** | Minimisasi biaya dengan simplex dua fase (PHP murni, tanpa instalasi tambahan) atau `lp_solve` CLI. Menampilkan status (optimal/infeasible/unbounded), slack/surplus tiap kendala, kendala aktif (binding), dan **diagnosis infeasible** dengan LP elastis (nutrisi mana yang tidak terpenuhi, berapa kekurangannya, dan saran bahan). |
| **Advanced Trial & Error** | Slider + input per bahan, hitung ulang **real-time** (nutrisi, biaya, AF/DM), indikator hijau/merah, **auto-balance 100%**, kunci bahan, normalisasi, “isi sisa”, salin hasil LP, **asisten formulasi** (saran bahan yang perlu dinaikkan/diturunkan), dan verifikasi silang hasil browser vs server. |

Fitur lain: database bahan pakan (25 bahan, 6 kategori, 14 atribut nutrisi, sumber & status verifikasi per nilai), database ternak/fase/kebutuhan min–maks, konversi **As-Fed ↔ Dry Matter**, perbandingan side-by-side (LP vs Trial, antar sesi), riwayat dengan **snapshot JSON** (dapat diulang persis walau data master berubah), ekspor **PDF & Excel** (dengan grafik dan daftar referensi), RBAC (admin / nutrisionis / mahasiswa + peran kustom), dan **audit log**.

## Teknologi

Laravel 12 (PHP 8.2+) · Blade + Tailwind CSS + Alpine.js · Chart.js · MySQL 8 / MariaDB 10.6+ · Laravel Breeze · Spatie Laravel Permission · DomPDF · Laravel Excel · PHPUnit.

> PRD menyebut Laravel 11; versi 11 sudah tidak menerima patch keamanan sehingga dipakai Laravel 12 (struktur & cara kerja sama).

## Instalasi (XAMPP / Laragon / server biasa)

Prasyarat: PHP ≥ 8.2 (ekstensi `pdo_mysql`, `mbstring`, `gd`, `zip`, `xml`), Composer, MySQL/MariaDB. Node.js **tidak wajib** — aset CSS/JS hasil build sudah ada di `public/build`.

```bash
git clone <url-repo> feedformulation && cd feedformulation
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
# buat database kosong bernama "feedformulation" di phpMyAdmin, sesuaikan DB_* di .env
php artisan migrate --seed
php artisan serve             # buka http://127.0.0.1:8000
```

Akun demo (password `password` — **ganti setelah instalasi**):

| Peran | Email | Hak akses |
|---|---|---|
| admin | admin@feedformulation.test | semua, termasuk pengguna, peran, audit log |
| nutrisionis | nutrisionis@feedformulation.test | kelola data master, formulasi, simpan, riwayat, ekspor |
| mahasiswa | mahasiswa@feedformulation.test | lihat data referensi + simulasi (tanpa simpan/ekspor) |

Pengguna yang mendaftar sendiri otomatis berperan *mahasiswa*; admin dapat mengubah peran dan izin di menu **Peran & Izin**.

Mengubah tampilan? Jalankan `npm install && npm run build` (atau `npm run dev`).

### Solver lp_solve (opsional)

Solver bawaan sudah cukup dan selalu tersedia. Untuk memakai solver eksternal sesuai PRD: pasang `lp_solve` (`apt install lp-solve`; Windows: unduh dari SourceForge lp_solve), lalu set `LP_SOLVER=lp_solve` (dan `LP_SOLVE_PATH` bila tidak di PATH). Solver juga bisa dipilih per-optimasi di workspace. Jika binary tidak ditemukan, sistem kembali ke solver native.

## Cara pakai singkat

1. **Formulasi Baru** → pilih jenis ternak & fase (kebutuhan dimuat otomatis, bisa disesuaikan untuk sesi itu).
2. Pilih bahan (tombol *Rekomendasi* memilih bahan lazim untuk jenis ternak), ubah harga & batas min/maks bila perlu.
3. Tab **Linear Programming** → *Optimasi*. Tab **Trial & Error** → geser slider. Tab **Perbandingan** → bandingkan LP, trial, dan versi yang disimpan sementara.
4. **Simpan Formulasi** → tersimpan beserta snapshot. Dari **Riwayat**: ulangi perhitungan dari snapshot, buka kembali di workspace, ekspor PDF/Excel, atau bandingkan beberapa formulasi.

## Model perhitungan

- Nutrisi ransum: `Nutrisi_akhir = Σ (persentase_i × nilai_nutrisi_i)`; biaya: `Biaya = Σ (persentase_i × harga_i)`.
- Nilai bahan disimpan sesuai basis sumbernya (AF atau DM); BK selalu % as-fed. Konversi: `nilai_DM = nilai_AF / (BK/100)`, `harga_DM = harga_AF / (BK/100)`.
- Ruminansia diformulasikan pada basis **DM**, unggas pada basis **AF** (mengikuti NRC). Proporsi basis lain dihitung otomatis.
- LP: `min Σ c_i x_i` s.t. `Σ x_i = 1`, `Σ a_ij x_i ≥ min_j / ≤ maks_j`, `l_i ≤ x_i ≤ u_i`. Kendala BK pada basis DM dilinearkan (`BK ≥ m ⇔ Σ x_i·m/BK_i ≤ 1`).
- Nilai nutrisi yang tidak tersedia **tidak** diisi nol di database; saat dihitung dianggap 0 dan ditandai “tidak lengkap” beserta peringatan.
- Seluruh hasil dibulatkan 4 desimal.

Kode inti: `app/Services/Lp/` (solver) dan `app/Services/Formulasi/` (kalkulator, snapshot, formulator LP). Kalkulator browser (`resources/js/calculator.js`) adalah cerminan kalkulator PHP; server selalu menghitung ulang saat menyimpan.

## ⚠️ Catatan data

Nilai nutrisi dan kebutuhan pada seeder diambil dari tabel referensi yang umum dipakai (NRC 1994, NRC 2001, Kearl 1982, Hartadi dkk. 1997, Feedipedia, SNI) dan **harus dicek ulang ke dokumen aslinya** sebelum presentasi. Data yang belum dicocokkan ditandai *belum terverifikasi*; setelah dicek, tandai terverifikasi lewat halaman bahan (peran nutrisionis/admin). Harga bahan adalah ilustrasi — sesuaikan dengan harga pasar terkini.

## Pengujian

```bash
php artisan test
```

Mencakup unit test (simplex, kalkulator & konversi AF/DM, presisi, nilai kosong), integration test (LP untuk setiap fase bawaan, diagnosis infeasible, simpan & reproduksi dari snapshot setelah data master diubah, ekspor PDF/Excel, RBAC, validasi data master), serta uji silang solver native terhadap `lp_solve` bila terpasang.

## Data P3UB (Trial and Error Non Ruminansia)

`php artisan db:seed` juga memuat data workbook P3UB (Fakultas Peternakan UB) dari `database/data/p3ub.json`:
59 bahan pakan (kode `P3-…`, nama berakhiran "(P3UB)") dan 25 kebutuhan unggas (fase berakhiran "(P3UB)").
Semua nilai berstatus **belum terverifikasi**, as-fed, tanpa BK.

Untuk mengimpor ulang dari workbook (mis. versi yang diperbarui):

```bash
php artisan p3ub:impor path/ke/P3UB.xlsm                                  # simpan ke database
php artisan p3ub:impor path/ke/P3UB.xlsm --json=database/data/p3ub.json --tanpa-db   # perbarui data seeder
```

Aturan normalisasi: angka 0 pada kolom mineral/asam amino bahan ber-PK > 0 dianggap "tidak tersedia";
kebutuhan "a-b" = rentang min–maks, angka tunggal = minimum.
