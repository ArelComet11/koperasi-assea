<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\StatusPengajuan;
use App\Filament\Admin\Resources\PenerimaanBbmResource;
use App\Filament\Admin\Resources\PengajuanPembelianResource;
use App\Filament\Admin\Resources\TagihanResource;
use App\Filament\Support\KartuStatistik;
use App\Models\PengajuanPembelian;
use App\Services\PasokanService;
use App\Services\StokService;
use App\Support\Format;
use App\Support\Otorisasi;
use Filament\Widgets\Widget;

/** Header dasbor admin: sapaan sesuai jam, info singkat yang perlu diperhatikan, dan tombol pintas. */
class SapaanAdmin extends Widget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.sapaan-admin';

    public static function canView(): bool
    {
        return Otorisasi::user() !== null;
    }

    /** Salam berdasarkan jam zona waktu aplikasi. */
    public static function salam(int $jam): string
    {
        return match (true) {
            $jam < 11 => 'Selamat pagi',
            $jam < 15 => 'Selamat siang',
            $jam < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    /**
     * @return array{
     *     salam: string,
     *     nama: string,
     *     tanggal: string,
     *     info: array<int, array{teks: string, warna: string}>,
     *     tombol: array<int, array{label: string, url: string, ikon: string, utama: bool}>
     * }
     */
    protected function getViewData(): array
    {
        $user = Otorisasi::userWajib();
        $info = [];

        if (Otorisasi::bisa('pengajuan.view')) {
            $menunggu = PengajuanPembelian::query()->where('status', StatusPengajuan::MenungguPersetujuan->value)->count();
            $info[] = $menunggu > 0
                ? ['teks' => $menunggu.' pengajuan menunggu persetujuan', 'warna' => 'warning']
                : ['teks' => 'Tidak ada pengajuan yang menunggu', 'warna' => 'success'];
        }

        if (Otorisasi::bisa('penerimaan.view')) {
            $stok = app(StokService::class)->ringkasan();
            $persen = (float) app(PasokanService::class)->ringkasan()['persen'];
            $info[] = ['teks' => 'Stok fisik '.Format::liter($stok['fisik']), 'warna' => 'success'];
            $info[] = [
                'teks' => 'Pemakaian batas pasokan '.KartuStatistik::persen($persen).'%',
                'warna' => $persen >= 90 ? 'danger' : ($persen >= 70 ? 'warning' : 'gray'),
            ];
        }

        $tombol = [];

        if (Otorisasi::bisa('penerimaan.manage')) {
            $tombol[] = ['label' => 'Catat penerimaan BBM', 'url' => PenerimaanBbmResource::getUrl('create'), 'ikon' => 'heroicon-m-plus', 'utama' => true];
        }

        if (Otorisasi::bisa('pengajuan.view')) {
            $tombol[] = ['label' => 'Tinjau pengajuan', 'url' => PengajuanPembelianResource::getUrl('index'), 'ikon' => 'heroicon-m-clipboard-document-check', 'utama' => false];
        }

        if (Otorisasi::bisa('pembayaran.create')) {
            $tombol[] = ['label' => 'Catat pembayaran', 'url' => TagihanResource::getUrl('index'), 'ikon' => 'heroicon-m-banknotes', 'utama' => false];
        }

        if ($tombol !== [] && ! collect($tombol)->contains('utama', true)) {
            $tombol[0]['utama'] = true;
        }

        return [
            'salam' => self::salam((int) now()->format('G')),
            'nama' => $user->name,
            'tanggal' => now()->translatedFormat('l, d F Y'),
            'info' => $info,
            'tombol' => $tombol,
        ];
    }
}
