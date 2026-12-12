<?php

namespace App\Support;

/**
 * Alamat berkas logo dan favicon dengan penanda versi (waktu ubah berkas),
 * agar browser langsung memuat logo baru alih-alih salinan lama di cache.
 */
class AsetLogo
{
    /** Berkas di public/images/logo, mis. "logo-koperasi-128.png". */
    public static function logo(string $berkas): string
    {
        return self::berversi('images/logo/'.$berkas);
    }

    public static function favicon(): string
    {
        return self::berversi('favicon.ico');
    }

    private static function berversi(string $jalur): string
    {
        $berkas = public_path($jalur);

        return asset($jalur).(is_file($berkas) ? '?v='.filemtime($berkas) : '');
    }
}
