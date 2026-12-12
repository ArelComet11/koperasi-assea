<?php

namespace App\Filament\Anggota\Widgets;

use App\Models\SuratRekomendasi;
use App\Services\KuotaService;
use App\Support\Dec;
use App\Support\Format;
use App\Support\Otorisasi;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\HtmlString;

class KuotaSuratAnggota extends TableWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) Otorisasi::user()?->hasRole('anggota');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Sisa kuota BBM bulan ini per surat rekomendasi')
            ->query(fn () => SuratRekomendasi::query()->with(['kapal', 'kuotaBulanIni'])->aktifHariIni()
                ->orderBy('nomor_surat'))
            ->columns([
                TextColumn::make('nomor_surat')->label('Surat rekomendasi'),
                TextColumn::make('kapal.nama_kapal')->label('Kapal'),
                TextColumn::make('berlaku_sampai')->label('Berlaku sampai')->date('d/m/Y'),
                TextColumn::make('kuota')->label('Kuota/bulan')->state(fn (SuratRekomendasi $record) => Format::liter(app(KuotaService::class)->batas($record))),
                TextColumn::make('sisa')->label('Sisa bulan ini')
                    ->state(fn (SuratRekomendasi $record) => self::meterSisa(app(KuotaService::class)->sisa($record), app(KuotaService::class)->batas($record)))
                    ->html(),
            ])
            ->emptyStateIcon('heroicon-o-document-text')
            ->emptyStateHeading('Belum ada surat rekomendasi aktif')
            ->emptyStateDescription('Sisa kuota akan tampil di sini setelah koperasi mencatat surat rekomendasi kapal Anda.')
            ->paginated(false);
    }

    /** Sisa kuota dalam liter beserta bilah meter; kuning bila tinggal 30% atau kurang, merah bila 10% atau kurang. */
    public static function meterSisa(string $sisa, string $batas): HtmlString
    {
        $persen = Dec::gt($batas, 0) ? min(100, max(0, (float) $sisa / (float) $batas * 100)) : 0;
        $warna = $persen <= 10 ? '#D71920' : ($persen <= 30 ? '#E5B51B' : '#078B4B');

        return new HtmlString(
            '<span style="display:block;font-weight:700;color:'.$warna.'">'.e(Format::liter($sisa)).'</span>'
            .'<span role="progressbar" aria-label="Sisa kuota" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'.round($persen).'"'
            .' style="display:block;width:9rem;max-width:100%;height:6px;margin-top:6px;border-radius:9999px;background:rgba(156,163,175,.3);overflow:hidden">'
            .'<span style="display:block;height:100%;width:'.round($persen, 1).'%;border-radius:9999px;background:'.$warna.'"></span>'
            .'</span>'
        );
    }
}
