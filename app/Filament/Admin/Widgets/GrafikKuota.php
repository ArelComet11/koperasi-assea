<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Support\GayaGrafik;
use App\Models\KuotaRekomendasiBulanan;
use App\Support\Otorisasi;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class GrafikKuota extends ChartWidget
{
    protected static ?int $sort = 7;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '380px';

    public static function canView(): bool
    {
        return Otorisasi::bisa('surat.view');
    }

    public function getHeading(): ?string
    {
        return 'Penggunaan kuota surat rekomendasi bulan ini (10 teratas, liter)';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = KuotaRekomendasiBulanan::query()->with('suratRekomendasi')
            ->where('periode', now()->startOfMonth()->toDateString())
            ->orderByRaw('(liter_terpakai + liter_dialokasikan) DESC')->limit(10)->get();

        /** Segmen tengah tumpukan tanpa sudut membulat; hanya ujung kanan (Sisa) yang membulat. */
        $segmen = ['borderRadius' => 0, 'borderSkipped' => false, 'maxBarThickness' => 22];

        return [
            'datasets' => [
                GayaGrafik::batang('Aktual', $rows->map(fn ($r) => (float) $r->liter_terpakai)->all(), GayaGrafik::HIJAU, $segmen),
                GayaGrafik::batang('Alokasi aktif', $rows->map(fn ($r) => (float) $r->liter_dialokasikan)->all(), GayaGrafik::KUNING, $segmen),
                GayaGrafik::batang('Sisa', $rows->map(fn ($r) => (float) $r->sisa)->all(), GayaGrafik::ABU, [
                    'borderRadius' => ['topRight' => 6, 'bottomRight' => 6],
                    'borderSkipped' => false,
                    'maxBarThickness' => 22,
                ]),
            ],
            'labels' => $rows->map(fn ($r) => $r->suratRekomendasi?->nomor_surat ?? '-')->all(),
        ];
    }

    protected function getOptions(): RawJs
    {
        return GayaGrafik::opsi(horizontal: true, bertumpuk: true, legenda: true);
    }
}
