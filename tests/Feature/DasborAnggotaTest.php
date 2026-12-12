<?php

namespace Tests\Feature;

use App\Filament\Anggota\Widgets\SapaanAnggota;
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
}
