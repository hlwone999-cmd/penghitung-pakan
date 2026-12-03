<?php

namespace Tests\Feature;

use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\Ternak;
use App\Services\Impor\P3ubImporter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class P3ubImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = ['EM', 'PK', 'LK', 'SK', 'Ca', 'P', 'Na', 'K', 'Cl', 'Mn', 'Zn', 'Arg', 'Cys', 'Gly', 'His', 'Isol', 'Leu', 'Lis', 'Met', 'Fenil', 'Thre', 'Trip', 'Tir', 'Val'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_memuat_seluruh_data_p3ub(): void
    {
        $this->assertSame(59, BahanPakan::where('sumber', 'P3UB')->count());
        $this->assertSame(25, FaseProduksi::where('nama_fase', 'like', '%(P3UB)')->count());
        foreach (['AYAM-PEJANTAN', 'KALKUN', 'ANGSA', 'ITIK', 'PUYUH', 'AYAM-BURAS', 'AYAM-ADUAN'] as $kode) {
            $this->assertSame('AF', Ternak::where('kode', $kode)->value('basis_kebutuhan'), $kode);
        }

        $jagung = BahanPakan::where('nama', 'Jagung Kuning (P3UB)')->firstOrFail()->load('komposisi.nutrisi');
        $this->assertSame(3370.0, $jagung->nilai('EM'));
        $this->assertNull($jagung->nilai('BK'), 'P3UB tidak memuat BK → kosong, bukan nol');
        $this->assertTrue($jagung->punyaDataBelumTerverifikasi());

        // 0 pada kolom asam amino bahan ber-PK > 0 = data tidak tersedia.
        $bekicot = BahanPakan::where('nama', 'Tepung Bekicot (P3UB)')->firstOrFail()->load('komposisi.nutrisi');
        $this->assertNull($bekicot->nilai('ARG'));
        $this->assertNull($bekicot->nilai('LYS'));
        $this->assertSame(4.35, $bekicot->nilai('MET'));

        $starter = FaseProduksi::where('nama_fase', 'Starter (P3UB)')->whereHas('ternak', fn ($q) => $q->where('kode', 'BROILER'))->firstOrFail();
        $lk = $starter->kebutuhan()->whereHas('nutrisi', fn ($q) => $q->where('kode', 'LK'))->firstOrFail();
        $this->assertSame([5.0, 8.0], [$lk->min_nilai, $lk->max_nilai]);
        $pk = $starter->kebutuhan()->whereHas('nutrisi', fn ($q) => $q->where('kode', 'PK'))->firstOrFail();
        $this->assertSame([22.0, null], [$pk->min_nilai, $pk->max_nilai]);
    }

    public function test_importer_membaca_workbook_dan_idempoten(): void
    {
        $wb = new Spreadsheet;
        $a = $wb->getActiveSheet()->setTitle('A');
        $a->fromArray(array_merge([null, null, null], self::HEADER), null, 'A4');
        $a->fromArray([null, 1, 'Itik Periode Stater', 2900, 22, '5-8', '3-5', 0.65, 0.4], null, 'A6');
        $b = $wb->createSheet()->setTitle('B');
        $b->fromArray(array_merge([null, null, 'BAHAN PAKAN', 'HARGA'], self::HEADER), null, 'A3');
        $b->fromArray([null, null, 'JAGUNG UJI', 4000, 3300, 8.5, 3.8, 2.2, 0.02, 0.28, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0.26, 0.18], null, 'A5');
        $b->fromArray([null, null, 'BUNGKIL UJI', 6000, 2240, 42], null, 'A8');
        $b->fromArray([null, null, 'MnSO4H2O', 5000, null, null, null, null, null, null, null, null, null, 36.4], null, 'A11');
        $path = tempnam(sys_get_temp_dir(), 'p3ub').'.xlsx';
        (new Xlsx($wb))->save($path);

        $imp = app(P3ubImporter::class);
        $data = $imp->bacaWorkbook($path);
        $this->assertSame(['ITIK', 'Starter'], [$data['kebutuhan'][0]['jenis'], $data['kebutuhan'][0]['periode']]);
        $this->assertSame([5.0, 8.0], $data['kebutuhan'][0]['kebutuhan']['LK']);
        $this->assertSame('energi', $data['bahan'][0]['kategori']);
        $this->assertArrayNotHasKey('NA', $data['bahan'][0]['nilai']);
        $this->assertSame('protein', $data['bahan'][1]['kategori']);
        $this->assertSame('mineral', $data['bahan'][2]['kategori']);
        $this->assertSame(364000.0, $data['bahan'][2]['nilai']['MN']);

        $this->artisan('p3ub:impor', ['file' => $path])->assertSuccessful();
        $this->artisan('p3ub:impor', ['file' => $path])->assertSuccessful();
        $this->assertSame(1, BahanPakan::where('nama', 'Jagung Uji (P3UB)')->count());
        @unlink($path);
    }
}
