<?php

namespace Tests\Feature;

use App\Filament\Anggota\Resources\PengajuanSayaResource\Pages\ViewPengajuanSaya;
use App\Filament\Anggota\Widgets\KuotaSuratAnggota;
use App\Filament\Anggota\Widgets\SapaanAnggota;
use App\Filament\Anggota\Widgets\TransaksiTerbaruAnggota;
use App\Filament\Support\TahapanPengajuan;
use App\Models\PengajuanPembelian;
use App\Services\PengajuanService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /**
     * @return array<string, array{0: array<string, string>, 1: array<int, string>, 2: string}>
     */
    public static function statusPengajuan(): array
    {
        return [
            'menunggu persetujuan' => [['status' => 'menunggu_persetujuan', 'status_pembayaran' => 'belum_dibayar', 'status_penyaluran' => 'belum'], ['selesai', 'aktif', 'menunggu', 'menunggu'], 'Menunggu persetujuan'],
            'disetujui belum bayar' => [['status' => 'disetujui', 'status_pembayaran' => 'belum_dibayar', 'status_penyaluran' => 'belum'], ['selesai', 'selesai', 'aktif', 'menunggu'], 'Disetujui'],
            'lunas belum disalurkan' => [['status' => 'disetujui', 'status_pembayaran' => 'lunas', 'status_penyaluran' => 'belum'], ['selesai', 'selesai', 'selesai', 'aktif'], 'Disetujui'],
            'selesai' => [['status' => 'selesai', 'status_pembayaran' => 'lunas', 'status_penyaluran' => 'selesai'], ['selesai', 'selesai', 'selesai', 'selesai'], 'Disetujui'],
            'ditolak' => [['status' => 'ditolak', 'status_pembayaran' => 'belum_dibayar', 'status_penyaluran' => 'belum'], ['selesai', 'gagal', 'menunggu', 'menunggu'], 'Ditolak'],
        ];
    }

    #[DataProvider('statusPengajuan')]
    public function test_tahapan_pengajuan_mengikuti_status_yang_ada(array $atribut, array $keadaan, string $labelKeputusan): void
    {
        $langkah = TahapanPengajuan::langkah((new PengajuanPembelian)->forceFill($atribut));

        $this->assertSame($keadaan, array_column($langkah, 'keadaan'));
        $this->assertSame($labelKeputusan, $langkah[1]['label']);
    }

    public function test_halaman_detail_pengajuan_menampilkan_tahapan(): void
    {
        $this->isiStok(5000);
        $this->terima(16000);
        [$anggota, $kapal, $surat, $user] = $this->buatAnggota('ANG-TAHAP');
        $this->actingAs($user);
        $pengajuan = app(PengajuanService::class)->ajukan($anggota, [
            'kapal_id' => $kapal->id,
            'surat_rekomendasi_id' => $surat->id,
            'liter_diminta' => 100,
            'tanggal_rencana' => today()->addDay()->toDateString(),
        ]);

        Livewire::actingAs($user)->test(ViewPengajuanSaya::class, ['record' => $pengajuan->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('Tahapan pengajuan')
            ->assertSee('Menunggu persetujuan')
            ->assertSee('BBM disalurkan');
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
