<?php

namespace Tests\Feature;

use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\KategoriBahan;
use App\Models\Nutrisi;
use App\Models\Referensi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataMasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function payload(array $nilai): array
    {
        $ids = Nutrisi::pluck('id', 'kode');
        $nutrisi = [];
        foreach ($ids as $kode => $id) {
            $nutrisi[$id] = ['nilai' => $nilai[$kode] ?? ''];
        }

        return [
            'kode' => 'UJI-01', 'nama' => 'Bahan Uji', 'kategori_id' => KategoriBahan::first()->id,
            'referensi_id' => Referensi::first()->id, 'basis' => 'AF', 'harga_per_kg' => 1000,
            'batas_min_default' => 0, 'batas_maks_default' => 50, 'aktif' => 1, 'nutrisi' => $nutrisi,
        ];
    }

    public function test_nilai_kosong_tidak_disimpan_sebagai_nol_dan_tercatat_audit(): void
    {
        $user = User::where('email', 'nutrisionis@feedformulation.test')->first();
        $this->actingAs($user)->post(route('bahan.store'), $this->payload(['BK' => 88, 'PK' => 20, 'CA' => 0]))->assertRedirect();

        $b = BahanPakan::where('kode', 'UJI-01')->firstOrFail();
        $this->assertSame(3, $b->komposisi()->count()); // BK, PK, dan Ca=0 (nol eksplisit)
        $this->assertNull($b->load('komposisi.nutrisi')->nilai('EM'));
        $this->assertSame(0.0, $b->nilai('CA'));
        $this->assertDatabaseHas('audit_logs', ['model_type' => 'BahanPakan', 'aksi' => 'dibuat', 'user_id' => $user->id]);
    }

    public function test_bk_wajib_untuk_basis_dm_dan_opsional_untuk_as_fed(): void
    {
        $user = User::where('email', 'nutrisionis@feedformulation.test')->first();
        $this->actingAs($user)->post(route('bahan.store'), ['basis' => 'DM'] + $this->payload(['PK' => 20]))->assertSessionHasErrors();
        $this->assertDatabaseMissing('bahan_pakan', ['kode' => 'UJI-01']);

        // Data as-fed tanpa BK (seperti tabel P3UB) boleh disimpan.
        $this->actingAs($user)->post(route('bahan.store'), $this->payload(['PK' => 20]))->assertSessionHasNoErrors();
        $this->assertNull(BahanPakan::where('kode', 'UJI-01')->firstOrFail()->load('komposisi.nutrisi')->nilai('BK'));
    }

    public function test_kebutuhan_wajib_bersumber_dan_min_tidak_melebihi_maks(): void
    {
        $user = User::where('email', 'admin@feedformulation.test')->first();
        $fase = FaseProduksi::first();
        $pk = Nutrisi::where('kode', 'PK')->first();

        $this->actingAs($user)->put(route('kebutuhan.update', $fase), ['kebutuhan' => [$pk->id => ['min' => 20, 'max' => null, 'referensi_id' => '']]])
            ->assertSessionHasErrors("kebutuhan.{$pk->id}.referensi_id");
        $this->actingAs($user)->put(route('kebutuhan.update', $fase), ['kebutuhan' => [$pk->id => ['min' => 25, 'max' => 20, 'referensi_id' => Referensi::first()->id]]])
            ->assertSessionHasErrors("kebutuhan.{$pk->id}.min");
    }

    public function test_pengguna_baru_berperan_mahasiswa(): void
    {
        $this->post('/register', ['name' => 'Baru', 'email' => 'baru@example.com', 'password' => 'password', 'password_confirmation' => 'password']);
        $this->assertTrue(User::where('email', 'baru@example.com')->first()->hasRole('mahasiswa'));
    }
}
