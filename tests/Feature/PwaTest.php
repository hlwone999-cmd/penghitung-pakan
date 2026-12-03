<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_depan_memuat_manifest_dan_popup_pasang(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('apple-touch-icon', false)
            ->assertSee('x-data="pasangAplikasi"', false);
    }

    public function test_halaman_login_dan_aplikasi_memuat_popup_pasang(): void
    {
        $this->get('/login')->assertOk()->assertSee('x-data="pasangAplikasi"', false);

        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('x-data="pasangAplikasi"', false)
            ->assertSee('Pasang aplikasi');
    }

    public function test_berkas_pwa_tersedia_dan_valid(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['scope']);
        $ukuran = collect($manifest['icons'])->pluck('sizes')->all();
        $this->assertContains('192x192', $ukuran);
        $this->assertContains('512x512', $ukuran);
        $this->assertContains('maskable', collect($manifest['icons'])->pluck('purpose')->all());

        foreach ($manifest['icons'] as $ikon) {
            $this->assertFileExists(public_path(ltrim($ikon['src'], '/')));
        }
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
    }
}
