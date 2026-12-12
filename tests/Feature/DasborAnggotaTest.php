<?php

namespace Tests\Feature;

use App\Filament\Anggota\Widgets\KuotaSuratAnggota;
use App\Filament\Anggota\Widgets\SapaanAnggota;
use App\Filament\Anggota\Widgets\TransaksiTerbaruAnggota;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class DasborAnggotaTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 19:00:00');
        $this->seedDasar();
        Filament::setCurrentPanel(Filament::getPanel('anggota'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_sapaan_anggota_menampilkan_salam_kode_info_dan_tombol_ajukan(): void
    {
        [, , , $user] = $this->buatAnggota('ANG-SAPA');

        Livewire::actingAs($user)->test(SapaanAnggota::class)
            ->assertSee('Selamat malam, Anggota ANG-SAPA')
            ->assertSee('Kode anggota ANG-SAPA')
            ->assertSee('Tidak ada pengajuan yang diproses')
            ->assertSee('Sisa kuota bulan ini 1.000 L')
            ->assertSee('Belum ada jadwal pembelian')
            ->assertSee('Ajukan pembelian BBM');
    }

    public function test_meter_sisa_kuota_berganti_warna_saat_kuota_menipis(): void
    {
        $this->assertStringContainsString('#078B4B', (string) KuotaSuratAnggota::meterSisa('800', '1000'));
        $this->assertStringContainsString('#E5B51B', (string) KuotaSuratAnggota::meterSisa('300', '1000'));
        $this->assertStringContainsString('#D71920', (string) KuotaSuratAnggota::meterSisa('50', '1000'));
        $this->assertStringContainsString('aria-valuenow="0"', (string) KuotaSuratAnggota::meterSisa('0', '0'));
    }

    public function test_dasbor_anggota_baru_menampilkan_meter_kuota_dan_ajakan_mengajukan(): void
    {
        [, , , $user] = $this->buatAnggota('ANG-BARU');

        Livewire::actingAs($user)->test(KuotaSuratAnggota::class)
            ->assertSee('1.000 L')
            ->assertSeeHtml('role="progressbar"');

        Livewire::actingAs($user)->test(TransaksiTerbaruAnggota::class)
            ->assertSee('Belum ada pengajuan')
            ->assertSee('Ajukan sekarang')
            ->assertSee('Lihat semua');
    }
}
