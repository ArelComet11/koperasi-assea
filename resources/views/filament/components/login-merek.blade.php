@php
    $panelAnggota = filament()->getId() === 'anggota';
@endphp

<aside class="login-merek" aria-hidden="true">
    @unless ($panelAnggota)
        {{-- Latar depot BBM 3D; hanya dipasang di laptop yang mendukung WebGL. --}}
        @php($logoKoperasi = app(\App\Services\PengaturanService::class)->logoUrl())
        <div class="login-merek__depot" data-depot-3d
             data-logo="{{ $logoKoperasi }}"
             data-logo-bawaan="{{ $logoKoperasi === asset('images/logo-koperasi.png') ? '1' : '0' }}"></div>
    @endunless

    <div class="login-merek__isi">
        <div class="login-merek__logo">
            <x-logo :size="64" circle />
        </div>

        <p class="login-merek__label">{{ $panelAnggota ? 'Layanan anggota' : 'Panel pengelola' }}</p>
        <h2 class="login-merek__judul">KSU Assea Lorgan Mandiri</h2>
        <p class="login-merek__teks">Sistem Informasi Koperasi &amp; SPBUN</p>

        <ul class="login-merek__daftar">
            @if ($panelAnggota)
                <li>Ajukan pembelian BBM untuk kapal Anda</li>
                <li>Pantau sisa kuota dan jadwal pembelian</li>
                <li>Lihat riwayat transaksi dan pembayaran</li>
            @else
                <li>Kelola pengajuan, jadwal, dan penyaluran BBM</li>
                <li>Pantau persediaan stok dan pasokan bulanan</li>
                <li>Catat tagihan, pembayaran, dan laporan</li>
            @endif
        </ul>

        <div @class(["login-merek__animasi", "login-merek__animasi--laut" => $panelAnggota]) data-animasi-kapal="{{ asset($panelAnggota ? 'animations/kapal-login.json' : 'animations/tangki-login.json') }}"></div>
    </div>

    <svg class="login-merek__ombak" viewBox="0 0 600 120" preserveAspectRatio="none">
        <path d="M0 60 C 100 20, 200 100, 300 60 S 500 20, 600 60 V120 H0 Z" fill="rgba(255,255,255,.08)" />
        <path d="M0 80 C 120 50, 220 120, 330 80 S 520 50, 600 85 V120 H0 Z" fill="rgba(255,255,255,.10)" />
    </svg>
</aside>

@vite('resources/js/login-kapal.js')

@unless ($panelAnggota)
    @vite('resources/js/login-depot.js')
@endunless
