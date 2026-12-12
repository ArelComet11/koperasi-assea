<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\StatusAktif;
use App\Enums\StatusPengajuan;
use App\Filament\Support\KartuStatistik;
use App\Models\Anggota;
use App\Models\Kapal;
use App\Models\PengajuanPembelian;
use App\Models\SuratRekomendasi;
use App\Services\PasokanService;
use App\Services\StokService;
use App\Support\Format;
use App\Support\Otorisasi;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatistikOperasional extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return Otorisasi::bisa('penerimaan.view');
    }

    protected function getHeading(): ?string
    {
        return 'Ringkasan operasional';
    }

    protected function getStats(): array
    {
        $stok = app(StokService::class)->ringkasan();
        $pasokan = app(PasokanService::class);
        $bulanIni = $pasokan->ringkasan();
        $riwayat = $pasokan->riwayat();
        $namaBulan = now()->translatedFormat('F Y');
        $suratAktif = SuratRekomendasi::query()->where('status', 'aktif')->whereDate('berlaku_mulai', '<=', today())->whereDate('berlaku_sampai', '>=', today())->count();
        $menunggu = PengajuanPembelian::query()->where('status', StatusPengajuan::MenungguPersetujuan->value)->count();

        return [
            Stat::make('Total anggota aktif', Anggota::query()->where('status', StatusAktif::Aktif->value)->count())->icon('heroicon-o-users'),
            Stat::make('Total kapal', Kapal::query()->count())->icon('heroicon-o-lifebuoy'),
            Stat::make('Surat rekomendasi aktif', $suratAktif)->icon('heroicon-o-document-text'),
            Stat::make('Total pengajuan', PengajuanPembelian::query()->count())->icon('heroicon-o-clipboard-document-list'),
            Stat::make('Menunggu persetujuan', $menunggu)->icon('heroicon-o-clock')->color($menunggu > 0 ? 'warning' : 'success'),
            KartuStatistik::tren('BBM diterima '.$namaBulan, Format::liter($bulanIni['diterima']), array_column($riwayat, 'diterima')),
            KartuStatistik::tren('BBM tersalurkan '.$namaBulan, Format::liter($bulanIni['disalurkan']), array_column($riwayat, 'disalurkan')),
            KartuStatistik::meterBatas($bulanIni),
            Stat::make('Stok BBM fisik', Format::liter($stok['fisik']))->icon('heroicon-o-archive-box')->color('success'),
        ];
    }
}
