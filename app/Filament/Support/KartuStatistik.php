<?php

namespace App\Filament\Support;

use App\Support\Format;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\HtmlString;

/**
 * Kartu ringkasan dashboard: nilai bulan berjalan + perubahan dari bulan lalu + garis tren kecil,
 * dan kartu meteran pemakaian batas pasokan.
 */
class KartuStatistik
{
    /**
     * @param  array<int, float>  $deret  Nilai per bulan, urut dari terlama; elemen terakhir = bulan berjalan.
     */
    public static function tren(string $label, string $nilai, array $deret): Stat
    {
        $bulanIni = (float) (end($deret) ?: 0);
        $bulanLalu = (float) ($deret[count($deret) - 2] ?? 0);

        $stat = Stat::make($label, $nilai)->chart($deret)->chartColor('success');

        if ($bulanIni <= 0) {
            return $stat->description('Belum ada data bulan ini')->descriptionColor('gray');
        }

        if ($bulanLalu <= 0) {
            return $stat->description('Belum ada data bulan lalu')->descriptionColor('gray');
        }

        $persen = round(($bulanIni - $bulanLalu) / $bulanLalu * 100, 1);

        if ($persen == 0) {
            return $stat->description('Sama dengan bulan lalu')->descriptionColor('gray');
        }

        $naik = $persen > 0;

        return $stat
            ->description(($naik ? 'Naik ' : 'Turun ').self::persen(abs($persen)).'% dari bulan lalu')
            ->descriptionIcon($naik ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down', IconPosition::Before)
            ->descriptionColor($naik ? 'success' : 'warning');
    }

    /**
     * @param  array{batas: string, digunakan: string, sisa_alokasi: string, persen: float}  $ringkasan  Hasil PasokanService::ringkasan().
     */
    public static function meterBatas(array $ringkasan): Stat
    {
        $persen = (float) $ringkasan['persen'];
        $warna = $persen >= 90 ? 'danger' : ($persen >= 70 ? 'warning' : 'success');
        $warnaBatang = match ($warna) {
            'danger' => '#D71920',
            'warning' => GayaGrafik::KUNING,
            default => GayaGrafik::HIJAU,
        };
        $lebar = min(100, max(0, $persen));

        $keterangan = e(Format::liter($ringkasan['sisa_alokasi']).' tersisa dari '.Format::liter($ringkasan['batas']));

        $meter = new HtmlString(
            '<span style="display:block">'.$keterangan.'</span>'
            .'<span role="progressbar" aria-label="Pemakaian batas pasokan" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'.$lebar.'"'
            .' style="display:block;width:14rem;max-width:100%;height:8px;margin-top:10px;border-radius:9999px;background:rgba(156,163,175,.3);overflow:hidden">'
            .'<span style="display:block;height:100%;width:'.$lebar.'%;border-radius:9999px;background:'.$warnaBatang.'"></span>'
            .'</span>'
        );

        return Stat::make('Pemakaian batas pasokan', self::persen($persen).'%')
            ->icon('heroicon-o-chart-bar-square')
            ->description($meter)
            ->descriptionColor($warna);
    }

    /** Format persen gaya Indonesia: 12,5 atau 80 (tanpa ,0). */
    private static function persen(float $nilai): string
    {
        return rtrim(rtrim(number_format($nilai, 1, ',', '.'), '0'), ',');
    }
}
