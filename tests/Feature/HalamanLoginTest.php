<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class HalamanLoginTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seedDasar();
    }

    public function test_login_admin_menampilkan_panel_merek_pengelola_dan_petunjuk(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('class="login-merek"', false)
            ->assertSee('Panel pengelola')
            ->assertDontSee('Layanan anggota')
            ->assertSee('Masuk dengan username dan kata sandi yang diberikan koperasi.');
    }

    public function test_login_anggota_menampilkan_panel_merek_anggota(): void
    {
        $this->get('/anggota/login')
            ->assertOk()
            ->assertSee('Layanan anggota')
            ->assertSee('Ajukan pembelian BBM untuk kapal Anda')
            ->assertDontSee('Panel pengelola');
    }

    public function test_login_admin_memuat_animasi_tangki_dan_login_anggota_memuat_animasi_kapal(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee(asset('animations/tangki-login.json'), false)
            ->assertDontSee(asset('animations/kapal-login.json'), false);

        $this->get('/anggota/login')
            ->assertOk()
            ->assertSee(asset('animations/kapal-login.json'), false)
            ->assertDontSee(asset('animations/tangki-login.json'), false);

        foreach (['tangki-login.json', 'kapal-login.json'] as $berkas) {
            $animasi = json_decode(file_get_contents(public_path('animations/'.$berkas)), true);

            $this->assertIsArray($animasi, $berkas);
            $this->assertNotEmpty($animasi['layers'], $berkas);
        }
    }

    public function test_depot_3d_hanya_dipasang_di_login_admin(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('data-depot-3d', false)
            ->assertSee('data-logo="'.asset('images/logo-koperasi.png').'"', false)
            ->assertSee('data-logo-bawaan="1"', false);

        $this->get('/anggota/login')
            ->assertOk()
            ->assertDontSee('data-depot-3d', false);
    }

    public function test_panel_merek_tidak_muncul_di_halaman_setelah_login(): void
    {
        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()
            ->assertDontSee('class="login-merek"', false);
    }
}
