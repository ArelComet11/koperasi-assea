<?php

namespace App\Filament\Admin\Widgets;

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
        $bulanIni = app(PasokanService::class)->ringkasan();
        $namaBulan = now()->translatedFormat('F Y');

        return [
            Stat::make('Stok fisik saat ini', Format::liter($s['fisik']))->icon('heroicon-o-archive-box')->description('Saldo tangki saat ini (seluruh periode)')->color('success'),
            Stat::make('Total penerimaan', Format::liter($bulanIni['diterima']))->description('Bulan '.$namaBulan),
            Stat::make('Total penyaluran', Format::liter($bulanIni['disalurkan']))->description('Bulan '.$namaBulan),
        ];
    }
}
