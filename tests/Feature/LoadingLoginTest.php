<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class LoadingLoginTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seedDasar();
    }

    public function test_halaman_login_kedua_panel_memuat_overlay_loading_mode_login(): void
    {
        foreach (['/admin/login', '/anggota/login'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('id="assea-loading"', false)
                ->assertSee('data-halaman="login"', false)
                ->assertSee(asset('animations/loading-login.json'), false);
        }

        $this->assertIsArray(json_decode(file_get_contents(public_path('animations/loading-login.json')), true));
    }

    public function test_halaman_panel_setelah_login_memuat_overlay_mode_panel(): void
    {
        [, , , $userAnggota] = $this->buatAnggota();

        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()
            ->assertSee('data-halaman="panel"', false);

        $this->flushSession();
        $this->actingAs($userAnggota)->get('/anggota')
            ->assertOk()
            ->assertSee('data-halaman="panel"', false);
    }
}
