<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class LogoKoperasiTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seedDasar();
    }

    public function test_berkas_logo_tanpa_latar_tersedia_dalam_berbagai_ukuran(): void
    {
        foreach ([
            'logo-koperasi-64.png' => 64,
            'logo-koperasi-128.png' => 128,
            'logo-koperasi-256.png' => 256,
            'favicon-16.png' => 16,
            'favicon-32.png' => 32,
            'icon-192.png' => 192,
            'apple-touch-icon.png' => 180,
        ] as $berkas => $sisi) {
            $ukuran = getimagesize(public_path('images/logo/'.$berkas));

            $this->assertSame([$sisi, $sisi], [$ukuran[0], $ukuran[1]], $berkas);
        }

        $this->assertStringStartsWith("\x00\x00\x01\x00", file_get_contents(public_path('favicon.ico')));
    }

    public function test_panel_dan_landing_memakai_favicon_logo_koperasi(): void
    {
        foreach (['/', '/admin/login', '/anggota/login'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee(asset('images/logo/favicon-32.png'), false)
                ->assertSee(asset('images/logo/apple-touch-icon.png'), false)
                ->assertDontSee(asset('images/logo-koperasi.png'), false);
        }
    }

    public function test_alamat_logo_dan_favicon_memakai_penanda_versi_agar_cache_browser_diperbarui(): void
    {
        $versi = filemtime(public_path('favicon.ico'));

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee(asset('favicon.ico').'?v='.$versi, false)
            ->assertSee(asset('images/logo/favicon-32.png').'?v=', false)
            ->assertSee(asset('images/logo/logo-koperasi-256.png').'?v=', false);
    }

    public function test_header_dasbor_memakai_logo_transparan_ukuran_sesuai(): void
    {
        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()
            ->assertSee(asset('images/logo/logo-koperasi-128.png'), false);
    }
}
