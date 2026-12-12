<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Support\KartuStatistik;
use App\Services\PasokanService;
use App\Services\StokService;
use App\Support\Format;
use App\Support\Otorisasi;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StokStats extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static bool $isDiscovered = false;

    public static function canView(): bool
    {
        return Otorisasi::bisa('stok.view');
    }

    protected function getStats(): array
    {
        $s = app(StokService::class)->ringkasan();
        $pasokan = app(PasokanService::class);
        $bulanIni = $pasokan->ringkasan();
        $riwayat = $pasokan->riwayat();
        $namaBulan = now()->translatedFormat('F Y');

        return [
            Stat::make('Stok fisik saat ini', Format::liter($s['fisik']))->icon('heroicon-o-archive-box')->description('Saldo tangki saat ini (seluruh periode)')->color('success'),
            KartuStatistik::tren('Penerimaan '.$namaBulan, Format::liter($bulanIni['diterima']), array_column($riwayat, 'diterima')),
            KartuStatistik::tren('Penyaluran '.$namaBulan, Format::liter($bulanIni['disalurkan']), array_column($riwayat, 'disalurkan')),
        ];
    }
}
