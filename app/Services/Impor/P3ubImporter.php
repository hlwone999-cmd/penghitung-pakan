<?php

namespace App\Services\Impor;

use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\KategoriBahan;
use App\Models\KebutuhanNutrisi;
use App\Models\KomposisiNutrisiBahan;
use App\Models\Nutrisi;
use App\Models\Referensi;
use App\Models\Ternak;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Impor data workbook P3UB "Trial and Error Non Ruminansia" (Fak. Peternakan UB).
 *
 * - Sheet "A": tabel kebutuhan zat makanan 25 jenis/periode unggas.
 * - Sheet "B": tabel komposisi bahan pakan (as-fed, tanpa kolom BK) + harga.
 *
 * Normalisasi (dicatat di 'catatan' hasil baca):
 * - Angka 0 pada kolom mineral/asam amino bahan ber-PK > 0 dianggap "data tidak
 *   tersedia" (P3UB mengisi sel kosong dengan 0) → disimpan kosong, bukan nol.
 * - Bahan ber-PK 0 yang tercatat memiliki asam amino (salinan baris bergeser)
 *   → asam amino di-nol-kan.
 * - Kolom Mn/Zn bersatuan ppm; nilai < 100 pada garam mineral (mis. MnSO4·H2O
 *   36,4) adalah persen → dikonversi ke ppm (× 10.000).
 * - Kebutuhan: angka tunggal = minimum; "a-b" = rentang minimum–maksimum.
 */
class P3ubImporter
{
    public const REF = 'P3UB';

    /** Kolom nutrisi sheet A (mulai D) dan sheet B (mulai E) — urutan sama. */
    public const KOLOM = ['EM', 'PK', 'LK', 'SK', 'CA', 'P', 'NA', 'K', 'CL', 'MN', 'ZN',
        'ARG', 'CYS', 'GLY', 'HIS', 'ILE', 'LEU', 'LYS', 'MET', 'PHE', 'THR', 'TRP', 'TYR', 'VAL'];

    private const HEADER = ['EM', 'PK', 'LK', 'SK', 'CA', 'P', 'NA', 'K', 'CL', 'MN', 'ZN',
        'ARG', 'CYS', 'GLY', 'HIS', 'ISOL', 'LEU', 'LIS', 'MET', 'FENIL', 'THRE', 'TRIP', 'TIR', 'VAL'];

    private const MINERAL_AA = ['CA', 'P', 'NA', 'K', 'CL', 'MN', 'ZN', 'ARG', 'CYS', 'GLY', 'HIS', 'ILE', 'LEU', 'LYS', 'MET', 'PHE', 'THR', 'TRP', 'TYR', 'VAL'];

    private const ASAM_AMINO = ['ARG', 'CYS', 'GLY', 'HIS', 'ILE', 'LEU', 'LYS', 'MET', 'PHE', 'THR', 'TRP', 'TYR', 'VAL'];

    /** Urutan blok bahan (dipisah baris kosong) pada sheet B. */
    private const BLOK_KATEGORI = ['energi', 'protein', 'mineral', 'energi'];

    /** Jenis unggas P3UB → kode ternak. */
    public const TERNAK = [
        'AYAM PEDAGING' => ['BROILER', 'Ayam Ras Pedaging (Broiler)'],
        'AYAM PETELUR' => ['LAYER', 'Ayam Ras Petelur (Layer)'],
        'AYAM PEJANTAN' => ['AYAM-PEJANTAN', 'Ayam Pejantan'],
        'KALKUN' => ['KALKUN', 'Kalkun'],
        'ANGSA' => ['ANGSA', 'Angsa'],
        'ITIK' => ['ITIK', 'Itik'],
        'PUYUH' => ['PUYUH', 'Puyuh'],
        'AYAM BURAS' => ['AYAM-BURAS', 'Ayam Buras (Kampung)'],
        'AYAM ADUAN' => ['AYAM-ADUAN', 'Ayam Aduan'],
    ];

    /** Baca workbook .xls/.xlsx/.xlsm menjadi struktur data netral. */
    public function bacaWorkbook(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("File tidak ditemukan: {$path}");
        }
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly(['A', 'B']);
        $wb = $reader->load($path);

        $a = $wb->getSheetByName('A');
        $b = $wb->getSheetByName('B');
        if (! $a || ! $b) {
            throw new RuntimeException('Workbook tidak memiliki sheet "A" (kebutuhan) dan "B" (bahan pakan) format P3UB.');
        }

        $catatan = [];
        $bahan = $this->bacaBahan($b->toArray(null, true, false, false), $catatan);
        $kebutuhan = $this->bacaKebutuhan($a->toArray(null, true, false, false));
        $wb->disconnectWorksheets();

        return ['sumber' => basename($path), 'bahan' => $bahan, 'kebutuhan' => $kebutuhan, 'catatan' => $catatan];
    }

    private function cariHeader(array $rows, int $kolomAwal): int
    {
        foreach ($rows as $i => $row) {
            $sel = array_map(fn ($v) => strtoupper(trim((string) $v)), array_slice($row, $kolomAwal, 24));
            if ($sel === self::HEADER) {
                return $i;
            }
        }
        throw new RuntimeException('Baris judul kolom nutrisi (EM, PK, LK, …, Val) tidak ditemukan.');
    }

    private function bacaBahan(array $rows, array &$catatan): array
    {
        $h = $this->cariHeader($rows, 4);
        $hasil = [];
        $blok = 0;
        $kosong = 0;
        $adaIsi = false;
        $nomor = [];

        for ($i = $h + 2; $i < count($rows); $i++) {
            $nama = trim(preg_replace('/\s+/', ' ', (string) ($rows[$i][2] ?? '')));
            $harga = $rows[$i][3] ?? null;
            if ($nama === '' || ! is_numeric($harga)) {
                $kosong++;
                if ($kosong >= 2 && $adaIsi) { // pemisah antarblok
                    $blok++;
                    $adaIsi = false;
                }
                continue;
            }
            $kosong = 0;
            $adaIsi = true;

            $v = [];
            foreach (self::KOLOM as $k => $kode) {
                $x = $rows[$i][4 + $k] ?? null;
                $v[$kode] = is_numeric($x) ? (float) $x : null;
            }

            $kat = self::BLOK_KATEGORI[min($blok, count(self::BLOK_KATEGORI) - 1)];
            $up = strtoupper($nama);
            if (str_contains($up, 'METIONIN') || str_contains($up, 'LYSIN') || str_contains($up, 'LISIN')) {
                $kat = 'asam_amino';
            } elseif (str_contains($up, 'PREMIX')) {
                $kat = 'tambahan';
            }

            $label = $this->rapikanNama($nama);
            if (($v['PK'] ?? 0) > 0) {
                foreach (self::MINERAL_AA as $kode) {
                    if ($v[$kode] === 0.0) {
                        $v[$kode] = null;
                    }
                }
            } elseif ($v['PK'] === 0.0) {
                $aa = array_filter(array_intersect_key($v, array_flip(self::ASAM_AMINO)), fn ($x) => $x > 0);
                if ($aa) {
                    foreach (self::ASAM_AMINO as $kode) {
                        $v[$kode] = 0.0;
                    }
                    $catatan[] = "{$label}: PK 0 tetapi tercantum asam amino (".implode(', ', array_keys($aa)).') — kemungkinan salinan baris bergeser; asam amino di-nol-kan.';
                }
            }
            foreach (['MN', 'ZN'] as $kode) {
                if ($kat === 'mineral' && $v[$kode] !== null && $v[$kode] > 0 && $v[$kode] < 100) {
                    $catatan[] = "{$label}: {$kode} {$v[$kode]} pada kolom ppm dibaca sebagai % → ".($v[$kode] * 10000).' ppm.';
                    $v[$kode] *= 10000;
                }
            }

            $prefix = ['energi' => 'E', 'protein' => 'P', 'mineral' => 'M', 'asam_amino' => 'A', 'tambahan' => 'T'][$kat];
            $nomor[$prefix] = ($nomor[$prefix] ?? 0) + 1;

            $hasil[] = [
                'kode' => sprintf('P3-%s%02d', $prefix, $nomor[$prefix]),
                'nama' => $label.' (P3UB)',
                'nama_asli' => $nama,
                'kategori' => $kat,
                'harga' => (float) $harga,
                'nilai' => array_filter($v, fn ($x) => $x !== null),
            ];
        }

        // Baris dengan komposisi identik (indikasi salin-tempel) dilaporkan, tidak diubah.
        $sidik = [];
        foreach ($hasil as $b) {
            if (count($b['nilai']) >= 10) {
                $sidik[md5(json_encode($b['nilai']))][] = $b['nama'];
            }
        }
        foreach ($sidik as $nama) {
            if (count($nama) > 1) {
                $catatan[] = 'Komposisi identik: '.implode(' = ', $nama).' — periksa sumber.';
            }
        }

        return $hasil;
    }

    private function bacaKebutuhan(array $rows): array
    {
        $h = $this->cariHeader($rows, 3);
        $hasil = [];
        for ($i = $h + 2; $i < count($rows); $i++) {
            $nama = trim(preg_replace('/\s+/', ' ', (string) ($rows[$i][2] ?? '')));
            if ($nama === '') {
                continue;
            }
            [$jenis, $periode] = $this->pecahNama($nama);
            $req = [];
            foreach (self::KOLOM as $k => $kode) {
                $x = $this->rentang($rows[$i][3 + $k] ?? null);
                if ($x) {
                    $req[$kode] = $x;
                }
            }
            $hasil[] = ['nama_asli' => $nama, 'jenis' => $jenis, 'periode' => $periode, 'kebutuhan' => $req];
        }

        return $hasil;
    }

    /** @return array{0: string, 1: string} kunci jenis (uppercase) dan nama periode. */
    private function pecahNama(string $nama): array
    {
        $up = strtoupper($nama);
        foreach (array_keys(self::TERNAK) as $jenis) {
            if (str_starts_with($up, $jenis)) {
                $sisa = trim(substr($nama, strlen($jenis)));
                $sisa = trim(preg_replace('/^periode\b/i', '', $sisa));
                $sisa = preg_replace('/\bstater\b/i', 'Starter', $sisa);

                return [$jenis, $sisa === '' ? 'Semua periode' : ucwords(strtolower($sisa))];
            }
        }
        throw new RuntimeException("Jenis unggas tidak dikenali: {$nama}");
    }

    /** @return array{0: ?float, 1: ?float}|null */
    private function rentang(mixed $x): ?array
    {
        if (is_numeric($x)) {
            return [(float) $x, null];
        }
        if (is_string($x) && preg_match('/^\s*([\d.,]+)\s*[-–]\s*([\d.,]+)\s*$/u', $x, $m)) {
            return [(float) str_replace(',', '.', $m[1]), (float) str_replace(',', '.', $m[2])];
        }

        return null;
    }

    /** Nama baku untuk singkatan/ejaan di tabel P3UB (nama asli tetap dicatat). */
    private const NAMA = [
        'BUNGKIL KEDELE' => 'Bungkil Kedelai',
        'KACANG KEDELE' => 'Kacang Kedelai',
        'BUNGKIL.B.MATAHARI' => 'Bungkil Biji Bunga Matahari',
        'BUNGKIL.KC. TANAH' => 'Bungkil Kacang Tanah',
        'BUTERMILK KERING' => 'Buttermilk Kering',
        'HIDROLISIS I. RUMEN' => 'Hidrolisat Isi Rumen',
        'T IKAN(ANCOVETTA)' => 'Tepung Ikan (Ancovetta)',
        'T.IKAN (HERRING))' => 'Tepung Ikan (Herring)',
        'T.IKAN (MENHADEN)' => 'Tepung Ikan (Menhaden)',
        'T. DAUN GAMAL' => 'Tepung Daun Gamal',
        'MBM' => 'Meat Bone Meal (MBM)',
        'CA3(PO4)2' => 'Trikalsium Fosfat Ca3(PO4)2',
        'CACO3' => 'Kalsium Karbonat (CaCO3)',
        'DICALCIUM PHOSPHAT' => 'Dikalsium Fosfat',
        'DL METIONIN' => 'DL-Metionin',
        'L-LYSIN HCL' => 'L-Lisin HCl',
        'MNSO4H2O' => 'Mangan Sulfat (MnSO4·H2O)',
    ];

    private function rapikanNama(string $nama): string
    {
        if (isset(self::NAMA[strtoupper($nama)])) {
            return self::NAMA[strtoupper($nama)];
        }
        $nama = preg_replace('/\(\s+/', '(', $nama);
        $nama = preg_replace('/\)+/', ')', $nama);
        if (preg_match('/\d/', $nama) || $nama !== strtoupper($nama)) {
            return $nama; // rumus kimia / nama campuran huruf dibiarkan
        }
        $t = ucwords(strtolower($nama), " \t.(");

        return str_replace(['Mbm', 'T.ikan', 'T Ikan'], ['MBM', 'T. Ikan', 'T. Ikan'], $t);
    }

    /** Simpan data hasil baca ke database (idempoten). */
    public function simpan(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $ref = Referensi::updateOrCreate(['kode' => self::REF], [
                'judul' => 'Program Penyusunan Pakan Unggas (P3UB) – Trial and Error Non Ruminansia',
                'penulis' => 'Natsir, M.H.',
                'penerbit' => 'Fakultas Peternakan, Universitas Brawijaya, Malang',
                'tahun' => null,
                'jenis' => 'lainnya',
                'terverifikasi' => false,
                'catatan' => 'Diimpor dari workbook P3UB ('.($data['sumber'] ?? 'xlsm').'). Nilai komposisi as-fed tanpa BK; harga dari workbook (bukan harga pasar terkini). Perlu dicek ke sumber primer.',
            ]);
            $kategori = KategoriBahan::pluck('id', 'kode');
            $nutrisi = Nutrisi::pluck('id', 'kode');

            $nBahan = 0;
            foreach ($data['bahan'] as $b) {
                $bahan = BahanPakan::updateOrCreate(['kode' => $b['kode']], [
                    'nama' => $b['nama'],
                    'nama_latin' => null,
                    'kategori_id' => $kategori[$b['kategori']],
                    'referensi_id' => $ref->id,
                    'sumber' => self::REF,
                    'tahun' => null,
                    'satuan_default' => 'kg',
                    'basis' => 'AF',
                    'harga_per_kg' => $b['harga'],
                    'batas_min_default' => 0,
                    'batas_maks_default' => 100,
                    'deskripsi' => "Data tabel P3UB (\"{$b['nama_asli']}\"); nilai as-fed, BK tidak tersedia di sumber. Batas maksimum penggunaan tidak diberikan P3UB.",
                    'aktif' => true,
                ]);
                KomposisiNutrisiBahan::where('bahan_id', $bahan->id)->whereNotIn('nutrisi_id', array_map(fn ($k) => $nutrisi[$k], array_keys($b['nilai'])))->delete();
                foreach ($b['nilai'] as $kode => $nilai) {
                    KomposisiNutrisiBahan::updateOrCreate(['bahan_id' => $bahan->id, 'nutrisi_id' => $nutrisi[$kode]], [
                        'nilai' => $nilai, 'referensi_id' => $ref->id, 'sumber_ref' => self::REF, 'terverifikasi' => false,
                    ]);
                }
                $nBahan++;
            }

            $nFase = 0;
            $urut = [];
            foreach ($data['kebutuhan'] as $k) {
                [$kodeTernak, $namaTernak] = self::TERNAK[$k['jenis']];
                $ternak = Ternak::firstOrCreate(['kode' => $kodeTernak], [
                    'nama' => $namaTernak, 'jenis_ternak' => 'non_ruminansia', 'basis_kebutuhan' => 'AF',
                    'deskripsi' => 'Kebutuhan zat makanan dari tabel P3UB (Fakultas Peternakan UB).',
                ]);
                $urut[$ternak->id] ??= (int) FaseProduksi::where('ternak_id', $ternak->id)->where('nama_fase', 'not like', '%(P3UB)')->max('urutan');
                $fase = FaseProduksi::updateOrCreate(['ternak_id' => $ternak->id, 'nama_fase' => $k['periode'].' (P3UB)'], [
                    'keterangan' => "P3UB: {$k['nama_asli']}", 'konsumsi_bk_kg' => null, 'urutan' => ++$urut[$ternak->id],
                ]);
                KebutuhanNutrisi::where('fase_id', $fase->id)->whereNotIn('nutrisi_id', array_map(fn ($x) => $nutrisi[$x], array_keys($k['kebutuhan'])))->delete();
                foreach ($k['kebutuhan'] as $kode => [$min, $max]) {
                    KebutuhanNutrisi::updateOrCreate(['fase_id' => $fase->id, 'nutrisi_id' => $nutrisi[$kode]], [
                        'ternak_id' => $ternak->id, 'min_nilai' => $min, 'max_nilai' => $max,
                        'referensi_id' => $ref->id, 'sumber' => self::REF, 'terverifikasi' => false,
                    ]);
                }
                $nFase++;
            }

            return ['bahan' => $nBahan, 'fase' => $nFase];
        });
    }
}
