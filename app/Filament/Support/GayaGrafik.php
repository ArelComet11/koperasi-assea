<?php

namespace App\Filament\Support;

use Filament\Support\RawJs;

/**
 * Gaya visual bersama untuk semua grafik dashboard: batang membulat, grid tipis, angka sumbu diringkas
 * (rb / jt / M), dan tooltip berformat Indonesia. Warna teks, grid, dan tooltip tetap diatur Filament
 * supaya mode gelap ikut menyesuaikan.
 */
class GayaGrafik
{
    public const HIJAU = '#078B4B';

    public const HIJAU_TUA = '#075B37';

    public const KUNING = '#E5B51B';

    public const BIRU = '#0B6FA4';

    public const ABU = '#C9D6CE';

    public const GARIS_BATAS = '#6B7280';

    /**
     * Opsi Chart.js. `$satuan` dipakai di tooltip dan sumbu: 'L' (liter), 'Rp', atau teks lain seperti 'transaksi'.
     */
    public static function opsi(string $satuan = 'L', bool $horizontal = false, bool $bertumpuk = false, bool $legenda = false): RawJs
    {
        // Filament menaruh opsi ini di atribut HTML berkutip ganda, jadi string JS wajib berkutip tunggal.
        $satuanJs = "'".str_replace(['\\', "'", '"'], ['\\\\', "\\'", ''], $satuan)."'";
        $sumbuNilai = $horizontal ? 'x' : 'y';
        $sumbuKategori = $horizontal ? 'y' : 'x';
        $indexAxis = $horizontal ? "'y'" : "'x'";
        $tumpuk = $bertumpuk ? 'true' : 'false';
        $tampilLegenda = $legenda ? 'true' : 'false';

        return RawJs::make(<<<JS
            {
                indexAxis: {$indexAxis},
                interaction: { mode: 'index', intersect: false },
                animation: { duration: 700, easing: 'easeOutQuart' },
                layout: { padding: { top: 8 } },
                plugins: {
                    legend: {
                        display: {$tampilLegenda},
                        position: 'top',
                        align: 'start',
                        labels: { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10, boxHeight: 10, padding: 16, sort: (a, b) => a.datasetIndex - b.datasetIndex },
                    },
                    tooltip: {
                        padding: 12,
                        cornerRadius: 8,
                        boxWidth: 8,
                        boxHeight: 8,
                        boxPadding: 4,
                        usePointStyle: true,
                        titleFont: { weight: '600' },
                        callbacks: {
                            label: (konteks) => {
                                const satuan = {$satuanJs};
                                const nilai = konteks.parsed.{$sumbuNilai} ?? 0;
                                const angka = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(nilai);
                                const teks = satuan === 'Rp' ? 'Rp ' + angka : angka + ' ' + satuan;

                                return ' ' + konteks.dataset.label + ': ' + teks;
                            },
                        },
                    },
                },
                scales: {
                    {$sumbuNilai}: {
                        beginAtZero: true,
                        stacked: {$tumpuk},
                        grid: { drawTicks: false },
                        border: { display: false, dash: [4, 4] },
                        ticks: {
                            padding: 8,
                            maxTicksLimit: 6,
                            callback: (nilai) => {
                                const format = (n) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(n);
                                const mutlak = Math.abs(nilai);
                                const ringkas = mutlak >= 1e9 ? format(nilai / 1e9) + ' M'
                                    : mutlak >= 1e6 ? format(nilai / 1e6) + ' jt'
                                    : mutlak >= 1e3 ? format(nilai / 1e3) + ' rb'
                                    : format(nilai);

                                return {$satuanJs} === 'Rp' ? 'Rp ' + ringkas : ringkas;
                            },
                        },
                    },
                    {$sumbuKategori}: {
                        stacked: {$tumpuk},
                        grid: { display: false },
                        ticks: { padding: 6, autoSkip: false, maxRotation: 0 },
                    },
                },
            }
        JS);
    }

    /**
     * Dataset batang dengan sudut membulat.
     *
     * @param  array<int, float|int>  $data
     * @param  string|array<int, string>  $warna
     * @param  array<string, mixed>  $tambahan
     * @return array<string, mixed>
     */
    public static function batang(string $label, array $data, string|array $warna, array $tambahan = []): array
    {
        return array_merge([
            'label' => $label,
            'data' => $data,
            'backgroundColor' => $warna,
            'borderWidth' => 0,
            'borderRadius' => 6,
            'borderSkipped' => 'start',
            'maxBarThickness' => 28,
            'categoryPercentage' => 0.7,
            'barPercentage' => 0.85,
        ], $tambahan);
    }

    /**
     * Warna batang per bulan: bulan berjalan tegas, bulan lain lebih pudar.
     *
     * @return array<int, string>
     */
    public static function sorotBulanIni(string $warna, int $tahun, int $jumlahBulan = 12): array
    {
        $indeksSorot = $tahun === now()->year ? now()->month - 1 : null;

        return array_map(
            fn (int $i): string => $i === $indeksSorot ? $warna : $warna.'8C',
            range(0, $jumlahBulan - 1),
        );
    }

    /**
     * Dataset garis putus-putus untuk penanda batas (misalnya batas pasokan bulanan).
     *
     * @param  array<int, float|int>  $data
     * @return array<string, mixed>
     */
    public static function garisBatas(string $label, array $data): array
    {
        return [
            'type' => 'line',
            'label' => $label,
            'data' => $data,
            'borderColor' => self::GARIS_BATAS,
            'backgroundColor' => self::GARIS_BATAS,
            'borderWidth' => 1.5,
            'borderDash' => [6, 4],
            'pointRadius' => 0,
            'pointHoverRadius' => 0,
            'fill' => false,
            'order' => -1,
        ];
    }

    /**
     * Dataset garis halus dengan area tipis di bawahnya.
     *
     * @param  array<int, float|int>  $data
     * @return array<string, mixed>
     */
    public static function area(string $label, array $data, string $warna): array
    {
        return [
            'label' => $label,
            'data' => $data,
            'borderColor' => $warna,
            'backgroundColor' => $warna.'1F',
            'borderWidth' => 2.5,
            'tension' => 0.35,
            'cubicInterpolationMode' => 'monotone',
            'fill' => true,
            'pointRadius' => 0,
            'pointHoverRadius' => 6,
            'pointHoverBackgroundColor' => $warna,
            'pointHoverBorderColor' => '#ffffff',
            'pointHoverBorderWidth' => 2,
        ];
    }
}
