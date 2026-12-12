<?php

namespace Tests\Feature;

use App\Filament\Admin\Widgets\GrafikKuota;
use App\Filament\Admin\Widgets\GrafikPemasukan;
use App\Filament\Admin\Widgets\GrafikPenerimaan;
use App\Filament\Admin\Widgets\GrafikPenyaluran;
use App\Filament\Admin\Widgets\GrafikTransaksi;
use App\Filament\Admin\Widgets\PasokanChart;
use App\Filament\Admin\Widgets\PenerimaanTerbaru;
use App\Filament\Admin\Widgets\SapaanAdmin;
use App\Filament\Admin\Widgets\StatistikOperasional;
use App\Filament\Admin\Widgets\StokStats;
use App\Filament\Support\AvatarInisial;
use App\Services\PasokanService;
use DOMDocument;
use DOMXPath;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class DashboardGrafikTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->seedDasar();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_riwayat_pasokan_berisi_enam_bulan_urut_dari_terlama_dengan_bulan_kosong_bernilai_nol(): void
    {
        $this->terima(8000, '2026-11-10');
        $this->terima(16000, '2026-12-05');

        $riwayat = app(PasokanService::class)->riwayat();

        $this->assertSame(
            ['2026-07-01', '2026-08-01', '2026-09-01', '2026-10-01', '2026-11-01', '2026-12-01'],
            array_column($riwayat, 'periode'),
        );
        $this->assertSame([0.0, 0.0, 0.0, 0.0, 8000.0, 16000.0], array_column($riwayat, 'diterima'));
    }

    public function test_kartu_ringkasan_menampilkan_perubahan_dari_bulan_lalu_dan_meteran_batas(): void
    {
        $this->terima(8000, '2026-11-10');
        $this->terima(16000, '2026-12-05');

        Livewire::test(StatistikOperasional::class)
            ->assertSee('BBM diterima Desember 2026')
            ->assertSee('Naik 100% dari bulan lalu')
            ->assertSee('Pemakaian batas pasokan')
            ->assertSee('tersisa dari');
    }

    public function test_kartu_ringkasan_tanpa_data_bulan_lalu_tidak_menampilkan_persen(): void
    {
        $this->terima(16000, '2026-12-05');

        Livewire::test(StokStats::class)
            ->assertSee('Belum ada data bulan lalu')
            ->assertDontSee('Naik')
            ->assertDontSee('Turun');
    }

    public function test_kartu_ringkasan_awal_bulan_tanpa_data_tidak_menampilkan_turun_100_persen(): void
    {
        $this->terima(8000, '2026-11-10');

        Livewire::test(StokStats::class)
            ->assertSee('Belum ada data bulan ini')
            ->assertDontSee('Turun');
    }

    public function test_sapaan_admin_menampilkan_salam_info_dan_semua_tombol_pintas(): void
    {
        $this->actingAs($this->admin());
        $this->terima(16000, '2026-12-05');

        Livewire::test(SapaanAdmin::class)
            ->assertSee('Selamat pagi, Admin')
            ->assertSee('Selasa, 15 Desember 2026')
            ->assertSee('Tidak ada pengajuan yang menunggu')
            ->assertSee('Stok fisik')
            ->assertSee('Pemakaian batas pasokan')
            ->assertSee('Catat penerimaan BBM')
            ->assertSee('Tinjau pengajuan')
            ->assertSee('Catat pembayaran');
    }

    public function test_sapaan_hanya_menampilkan_tombol_dan_info_sesuai_izin_pengguna(): void
    {
        $this->actingAs($this->finance());

        Livewire::test(SapaanAdmin::class)
            ->assertSee('Catat pembayaran')
            ->assertSee('Tinjau pengajuan')
            ->assertDontSee('Catat penerimaan BBM')
            ->assertDontSee('Stok fisik')
            ->assertDontSee('Pemakaian batas pasokan');
    }

    public function test_salam_mengikuti_jam(): void
    {
        $this->assertSame('Selamat pagi', SapaanAdmin::salam(6));
        $this->assertSame('Selamat siang', SapaanAdmin::salam(11));
        $this->assertSame('Selamat sore', SapaanAdmin::salam(15));
        $this->assertSame('Selamat malam', SapaanAdmin::salam(18));
    }

    public function test_avatar_inisial_meloloskan_html_dari_nama_dan_keterangan(): void
    {
        $html = (string) AvatarInisial::sel('<b>Budi</b> Santoso', 'KM <i>Laut</i>');

        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('<i>', $html);
        $this->assertStringContainsString('&lt;b&gt;Budi&lt;/b&gt; Santoso', $html);
        $this->assertSame('BS', AvatarInisial::inisial('Budi Santoso Putra'));
        $this->assertSame('-', (string) AvatarInisial::sel(null));
    }

    public function test_tabel_penerimaan_kosong_menampilkan_ajakan_mencatat_bagi_yang_berizin(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(PenerimaanTerbaru::class)
            ->assertSee('Belum ada penerimaan BBM')
            ->assertSee('Catat penerimaan BBM')
            ->assertSee('Lihat semua');

        $this->actingAs($this->finance());

        $this->assertFalse(PenerimaanTerbaru::canView());
    }

    public function test_tabel_penerimaan_berisi_data_tetap_menampilkan_tautan_lihat_semua(): void
    {
        $this->actingAs($this->admin());
        $this->terima(16000, '2026-12-05');

        Livewire::test(PenerimaanTerbaru::class)
            ->assertDontSee('Belum ada penerimaan BBM')
            ->assertSee('Lihat semua');
    }

    public function test_semua_grafik_dashboard_tetap_dapat_dirender(): void
    {
        $this->actingAs($this->admin());
        $this->terima(16000, '2026-12-05');

        foreach ([GrafikPenerimaan::class, GrafikPenyaluran::class, GrafikPemasukan::class, GrafikTransaksi::class, GrafikKuota::class, PasokanChart::class] as $grafik) {
            Livewire::test($grafik)->assertOk();
        }
    }

    public function test_opsi_grafik_tetap_di_dalam_atribut_dan_tidak_bocor_menjadi_teks_halaman(): void
    {
        $this->terima(16000, '2026-12-05');

        foreach ([GrafikPenerimaan::class, PasokanChart::class] as $grafik) {
            $dom = new DOMDocument;
            @$dom->loadHTML('<?xml encoding="utf-8"?>'.Livewire::test($grafik)->html());
            $xpath = new DOMXPath($dom);

            $this->assertSame(0, $xpath->query('//text()[contains(., "Intl.NumberFormat")]')->length, $grafik.': opsi grafik tercetak sebagai teks');
            $this->assertSame(1, $xpath->query('//*[@*[contains(., "Intl.NumberFormat")]]')->length, $grafik.': opsi grafik tidak ada di atribut');
        }
    }
}
