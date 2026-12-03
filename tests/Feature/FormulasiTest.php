<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\Formulasi;
use App\Models\KomposisiNutrisiBahan;
use App\Models\Laporan;
use App\Models\Nutrisi;
use App\Models\User;
use App\Services\Formulasi\FormulationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormulasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $role): User
    {
        return User::where('email', "{$role}@feedformulation.test")->first();
    }

    private function items(FaseProduksi $fase): array
    {
        $rum = $fase->ternak->jenis_ternak === 'ruminansia';
        $p3ub = str_ends_with($fase->nama_fase, '(P3UB)');

        return BahanPakan::with('kategori')->get()->filter(function ($b) use ($rum, $p3ub) {
            $k = $b->kategori->kode;
            if (($b->sumber === 'P3UB') !== $p3ub) {
                return false;
            }
            if ($p3ub) {
                return ! str_contains($b->nama, 'Konsentrat');
            }

            return $rum ? $k !== 'asam_amino' && ! in_array($b->kode, ['PR-03', 'EN-06'])
                        : $k !== 'hijauan' && ! in_array($b->kode, ['TB-01', 'PR-07']);
        })->map(fn ($b) => ['bahan_id' => $b->id])->values()->all();
    }

    public function test_database_memenuhi_ketentuan_minimum(): void
    {
        $this->assertGreaterThanOrEqual(20, BahanPakan::count());
        foreach (['hijauan', 'energi', 'protein', 'mineral', 'asam_amino', 'tambahan'] as $k) {
            $this->assertTrue(BahanPakan::whereHas('kategori', fn ($q) => $q->where('kode', $k))->exists(), "kategori {$k} kosong");
        }
        $this->assertGreaterThanOrEqual(10, Nutrisi::count());
        $this->assertSame(0, BahanPakan::whereNull('referensi_id')->count(), 'setiap bahan wajib bersumber');
        $this->assertSame(0, KomposisiNutrisiBahan::whereNull('referensi_id')->count());
    }

    public function test_lp_optimal_untuk_setiap_fase_bawaan(): void
    {
        $svc = app(FormulationService::class);
        foreach (FaseProduksi::with('ternak')->get() as $fase) {
            $snap = $svc->snapshot(['fase_id' => $fase->id, 'items' => $this->items($fase)]);
            $hasil = $svc->optimasi($snap);
            $this->assertSame('optimal', $hasil['status'], $fase->nama_fase);
            $this->assertEqualsWithDelta(100, $hasil['evaluasi']['total_persen'], 1e-4);
            foreach ($hasil['evaluasi']['nutrisi'] as $n) {
                if ($n['status'] !== null) {
                    $this->assertSame('ok', $n['status'], "{$fase->nama_fase}: {$n['kode']}");
                }
            }
        }
    }

    public function test_endpoint_optimasi_dan_diagnosis_infeasible(): void
    {
        $fase = FaseProduksi::whereHas('ternak', fn ($q) => $q->where('kode', 'SAPI-PERAH'))->where('nama_fase', 'like', 'Laktasi%')->first();
        $jagung = BahanPakan::where('kode', 'EN-01')->first();

        $sbm = BahanPakan::where('kode', 'PR-01')->first();
        $user = $this->user('nutrisionis');

        // Hanya konsentrat: serat (NDF/ADF) tidak mungkin terpenuhi.
        $res = $this->actingAs($user)->postJson(route('formulasi.optimasi'), [
            'fase_id' => $fase->id, 'items' => [['bahan_id' => $jagung->id], ['bahan_id' => $sbm->id]],
        ])->assertOk()->json('hasil');
        $this->assertSame('infeasible', $res['status']);
        $this->assertContains('NDF', array_column($res['diagnosis']['pelanggaran'], 'kode'));
        $this->assertNotNull($res['evaluasi'], 'komposisi kompromi tetap dievaluasi');

        // Satu bahan dengan batas maks 70%: penyebabnya batas penggunaan bahan.
        $res = $this->actingAs($user)->postJson(route('formulasi.optimasi'), [
            'fase_id' => $fase->id, 'items' => [['bahan_id' => $jagung->id]],
        ])->assertOk()->json('hasil');
        $this->assertSame('infeasible', $res['status']);
        $this->assertStringContainsString('kurang dari 100%', $res['diagnosis']['penyebab'][0]);
    }

    public function test_simpan_lp_dan_reproduksi_dari_snapshot_walau_data_master_berubah(): void
    {
        $user = $this->user('nutrisionis');
        $fase = FaseProduksi::first();
        $items = $this->items($fase);

        $res = $this->actingAs($user)->postJson(route('formulasi.store'), [
            'fase_id' => $fase->id, 'items' => $items, 'metode' => 'LP', 'nama' => 'Uji LP',
        ])->assertOk();
        $f = Formulasi::findOrFail($res->json('id'));
        $this->assertSame('optimal', $f->status);
        $this->assertGreaterThan(0, $f->detail()->count());
        $biayaAwal = $f->biaya_per_kg;

        // Ubah data master secara drastis.
        BahanPakan::query()->update(['harga_per_kg' => 1]);
        KomposisiNutrisiBahan::whereHas('nutrisi', fn ($q) => $q->where('kode', 'PK'))->update(['nilai' => 1]);

        $this->actingAs($user)->post(route('formulasi.ulang', $f))->assertRedirect();
        $ulang = session('ulang');
        $this->assertTrue($ulang['identik']);
        $this->assertEqualsWithDelta($biayaAwal, $ulang['biaya'], 1e-4);
        $this->assertTrue(AuditLog::where('model_type', 'Formulasi')->where('aksi', 'dibuat')->exists());
    }

    public function test_simpan_trial_dihitung_ulang_di_server(): void
    {
        $user = $this->user('nutrisionis');
        $fase = FaseProduksi::first();
        $a = BahanPakan::where('kode', 'EN-01')->first();
        $b = BahanPakan::where('kode', 'PR-01')->first();
        $res = $this->actingAs($user)->postJson(route('formulasi.store'), [
            'fase_id' => $fase->id, 'metode' => 'TRIAL', 'nama' => 'Uji Trial',
            'items' => [['bahan_id' => $a->id, 'persen' => 60], ['bahan_id' => $b->id, 'persen' => 40]],
        ])->assertOk();
        $f = Formulasi::find($res->json('id'));
        // 0,6×6000 + 0,4×9500 = 7400
        $this->assertEqualsWithDelta(7400, $f->biaya_per_kg, 1e-4);
        $this->assertSame('infeasible', $f->status); // tanpa mineral, Ca tidak terpenuhi
    }

    public function test_ekspor_pdf_dan_excel(): void
    {
        $user = $this->user('nutrisionis');
        $fase = FaseProduksi::first();
        $id = $this->actingAs($user)->postJson(route('formulasi.store'), ['fase_id' => $fase->id, 'items' => $this->items($fase), 'metode' => 'LP', 'nama' => 'Ekspor'])->json('id');

        $this->get(route('laporan.pdf', $id))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('laporan.excel', $id))->assertOk();
        $this->assertSame(2, Laporan::where('formulasi_id', $id)->count());
    }

    public function test_hak_akses_berbasis_peran(): void
    {
        $mhs = $this->user('mahasiswa');
        $fase = FaseProduksi::first();

        $this->actingAs($mhs)->get(route('bahan.index'))->assertOk();
        $this->actingAs($mhs)->get(route('formulasi.workspace'))->assertOk();
        $this->actingAs($mhs)->postJson(route('formulasi.optimasi'), ['fase_id' => $fase->id, 'items' => $this->items($fase)])->assertOk();
        $this->actingAs($mhs)->postJson(route('formulasi.store'), ['fase_id' => $fase->id, 'items' => $this->items($fase), 'metode' => 'LP', 'nama' => 'x'])->assertForbidden();
        $this->actingAs($mhs)->get(route('bahan.create'))->assertForbidden();
        $this->actingAs($mhs)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->user('nutrisionis'))->get(route('admin.audit.index'))->assertForbidden();
        $this->actingAs($this->user('admin'))->get(route('admin.audit.index'))->assertOk();

        // Nutrisionis lain tidak dapat melihat formulasi milik orang lain.
        $id = $this->actingAs($this->user('admin'))->postJson(route('formulasi.store'), ['fase_id' => $fase->id, 'items' => $this->items($fase), 'metode' => 'LP', 'nama' => 'milik admin'])->json('id');
        $this->actingAs($this->user('nutrisionis'))->get(route('formulasi.show', $id))->assertForbidden();
    }

    public function test_halaman_utama_dapat_dibuka(): void
    {
        $admin = $this->user('admin');
        foreach (['dashboard', 'bahan.index', 'ternak.index', 'referensi.index', 'nutrisi.index', 'formulasi.index', 'formulasi.workspace', 'perbandingan.index', 'admin.users.index', 'admin.roles.index', 'admin.audit.index'] as $r) {
            $this->actingAs($admin)->get(route($r))->assertOk();
        }
    }
}
