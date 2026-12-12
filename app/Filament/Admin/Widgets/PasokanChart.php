<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Support\GayaGrafik;
use App\Models\KuotaPasokanBulanan;
use App\Services\PasokanService;
use App\Support\Otorisasi;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class PasokanChart extends ChartWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static bool $isDiscovered = false;

    protected ?string $maxHeight = '300px';

    public static function canView(): bool
    {
        return Otorisasi::bisa('penerimaan.view');
    }

    public function getHeading(): ?string
    {
        return 'Pemakaian pasokan 6 bulan terakhir (liter)';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $labels = $diterima = $digunakan = $batas = [];
        for ($i = 5; $i >= 0; $i--) {
            $p = now()->startOfMonth()->subMonths($i);
            $r = KuotaPasokanBulanan::query()->where('periode', $p->toDateString())->first();
            $labels[] = $p->translatedFormat('M Y');
            $diterima[] = (float) ($r?->total_diterima ?? 0);
            $digunakan[] = (float) (($r?->total_dialokasikan ?? 0) + ($r?->total_disalurkan ?? 0));
            $batas[] = (float) ($r?->batas_liter ?? app(PasokanService::class)->batas());
        }

        return [
            'datasets' => [
                GayaGrafik::batang('Diterima', $diterima, GayaGrafik::HIJAU),
                GayaGrafik::batang('Alokasi + tersalurkan', $digunakan, GayaGrafik::KUNING),
                GayaGrafik::garisBatas('Batas pasokan', $batas),
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): RawJs
    {
        return GayaGrafik::opsi(legenda: true);
    }
}
