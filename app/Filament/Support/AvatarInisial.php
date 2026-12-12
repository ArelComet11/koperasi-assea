<?php

namespace App\Filament\Support;

use Illuminate\Support\HtmlString;

/** Isi sel tabel berupa lingkaran inisial berwarna, nama, dan keterangan kecil di bawahnya. */
class AvatarInisial
{
    /** @var array<int, string> */
    private const WARNA = ['#078B4B', '#0B6FA4', '#B7791F', '#7C3AED', '#C2410C', '#0F766E', '#BE185D'];

    public static function sel(?string $nama, ?string $keterangan = null): HtmlString
    {
        $nama = trim((string) $nama);

        if ($nama === '') {
            return new HtmlString('-');
        }

        $warna = self::WARNA[crc32($nama) % count(self::WARNA)];

        $html = '<span style="display:flex;align-items:center;gap:.625rem">'
            .'<span aria-hidden="true" style="display:inline-flex;flex-shrink:0;align-items:center;justify-content:center;width:2rem;height:2rem;border-radius:9999px;background:'.$warna.';color:#fff;font-size:.75rem;font-weight:700">'
            .e(self::inisial($nama))
            .'</span>'
            .'<span style="display:flex;flex-direction:column;line-height:1.25">'
            .'<span style="font-weight:600">'.e($nama).'</span>';

        if (filled($keterangan)) {
            $html .= '<span style="font-size:.75rem;opacity:.65">'.e($keterangan).'</span>';
        }

        return new HtmlString($html.'</span></span>');
    }

    public static function inisial(string $nama): string
    {
        return collect(preg_split('/\s+/u', trim($nama)) ?: [])
            ->map(fn (string $kata): string => (string) preg_replace('/^[^\p{L}\p{N}]+/u', '', $kata))
            ->filter()
            ->take(2)
            ->map(fn (string $kata): string => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->implode('') ?: '?';
    }
}
