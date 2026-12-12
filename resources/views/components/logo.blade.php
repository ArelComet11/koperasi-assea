@props(['size' => 48, 'circle' => false])
@php
    $pengaturan = app(\App\Services\PengaturanService::class);
    $kustom = $pengaturan->get('koperasi.logo');

    // Logo bawaan sudah transparan dan persegi; pilih berkas terkecil yang tetap tajam di layar retina (2x).
    $berkas = match (true) {
        $size <= 32 => 'logo-koperasi-64.png',
        $size <= 64 => 'logo-koperasi-128.png',
        default => 'logo-koperasi-256.png',
    };
    $src = $kustom ? $pengaturan->logoUrl() : \App\Support\AsetLogo::logo($berkas);

    // Varian lingkaran (di atas latar berwarna) memakai lingkaran putih; varian biasa tanpa kotak latar.
    $gaya = $circle
        ? 'background:#FFFFFF;border-radius:9999px;padding:'.round($size * 0.06).'px'
        : 'background:transparent';
@endphp
<span {{ $attributes }} role="img" aria-label="Logo Koperasi Serba Usaha Assea Lorgan Mandiri"
      style="display:inline-block;flex:none;box-sizing:border-box;width:{{ $size }}px;height:{{ $size }}px;{{ $gaya }}">
    <img src="{{ $src }}" alt="" width="{{ $size }}" height="{{ $size }}" style="display:block;width:100%;height:100%;object-fit:contain">
</span>
