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

    public function test_panel_merek_tidak_muncul_di_halaman_setelah_login(): void
    {
        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()
            ->assertDontSee('class="login-merek"', false);
    }
}
