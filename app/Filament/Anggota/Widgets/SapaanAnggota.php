<?php

namespace App\Filament\Anggota\Widgets;

use App\Enums\StatusPengajuan;
use App\Filament\Admin\Widgets\SapaanAdmin;
use App\Filament\Anggota\Resources\PengajuanSayaResource;
use App\Models\JadwalPembelian;
use App\Models\PengajuanPembelian;
use App\Models\SuratRekomendasi;
use App\Services\KuotaService;
use App\Support\Dec;
use App\Support\Format;
use App\Support\Otorisasi;
use Filament\Widgets\Widget;

/** Header dasbor anggota. Semua model memakai global scope "milik anggota", jadi info hanya milik anggota yang login. */
class SapaanAnggota extends Widget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -3;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.sapaan';

    public static function canView(): bool
    {
        return (bool) Otorisasi::user()?->hasRole('anggota');
    }

    /**
     * @return array{
     *     salam: string,
     *     nama: string,
     *     kode: string,
     *     tanggal: string,
     *     info: array<int, array{teks: string, warna: string}>,
     *     ajukanUrl: ?string
     * }
     */
    protected function getViewData(): array
    {
        $user = Otorisasi::userWajib();
        $a = $user->anggota;

        $diproses = PengajuanPembelian::query()
            ->whereIn('status', [StatusPengajuan::MenungguPersetujuan->value, StatusPengajuan::Disetujui->value])
            ->count();
        $jadwal = JadwalPembelian::query()->whereIn('status', ['terjadwal', 'ditunda'])->where('tanggal_waktu', '>=', now())->orderBy('tanggal_waktu')->first();
        $kuota = app(KuotaService::class);
        $sisaKuota = SuratRekomendasi::query()->with('kuotaBulanIni')->aktifHariIni()->get()
            ->reduce(fn (string $total, SuratRekomendasi $surat): string => Dec::add($total, $kuota->sisa($surat)), '0');

        $info = [
            $diproses > 0
                ? ['teks' => $diproses.' pengajuan sedang diproses', 'warna' => 'warning']
                : ['teks' => 'Tidak ada pengajuan yang diproses', 'warna' => 'gray'],
            ['teks' => 'Sisa kuota bulan ini '.Format::liter($sisaKuota), 'warna' => 'success'],
            $jadwal
                ? ['teks' => 'Jadwal berikutnya '.$jadwal->tanggal_waktu->translatedFormat('d M Y, H:i'), 'warna' => 'info']
                : ['teks' => 'Belum ada jadwal pembelian', 'warna' => 'gray'],
        ];

        return [
            'salam' => SapaanAdmin::salam((int) now()->format('G')),
            'nama' => $a?->nama_lengkap ?? $user->name,
            'kode' => $a?->kode_anggota ?? '-',
            'tanggal' => now()->translatedFormat('l, d F Y'),
            'info' => $info,
            'ajukanUrl' => PengajuanSayaResource::canCreate() ? PengajuanSayaResource::getUrl('create') : null,
        ];
    }
}
