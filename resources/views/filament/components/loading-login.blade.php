{{--
    Overlay animasi loading setelah tombol login diklik (logika di resources/js/loading-login.js).
    1. Halaman login: tampil saat aksi `authenticate` dikirim; ditutup lagi bila login gagal.
    2. Login berhasil: overlay tetap tampil selama server memuat dashboard, animasi melanjutkan dari titik yang sama,
       lalu keluar dengan halus setelah halaman selesai dimuat.
--}}
@php
    $berkasAnimasi = public_path('animations/loading-login.json');
    $urlAnimasi = asset('animations/loading-login.json') . (is_file($berkasAnimasi) ? '?v=' . filemtime($berkasAnimasi) : '');
@endphp

<style>
    .assea-loading {
        --assea-tunda-muncul: 0.9s;
        --assea-tunda-napas: 1.45s;
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.96);
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.35s ease, visibility 0.35s ease;
    }

    .dark .assea-loading {
        background: rgba(9, 9, 11, 0.96);
    }

    .assea-loading.is-visible {
        opacity: 1;
        visibility: visible;
        will-change: opacity;
    }

    .assea-loading.is-visible .assea-loading__isi {
        will-change: transform;
    }

    .assea-loading.is-visible.is-keluar {
        opacity: 0;
        transition: opacity 0.55s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.55s;
    }

    .assea-loading__isi {
        display: flex;
        flex-direction: column;
        align-items: center;
        transition: transform 0.55s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .assea-loading.is-keluar .assea-loading__isi {
        transform: scale(1.06);
    }

    /* Keluar langsung di halaman tujuan: @keyframes dijalankan compositor sejak paint pertama, tidak menunggu JavaScript. */
    .assea-loading.is-langsung-keluar {
        animation: assea-overlay-keluar 0.55s cubic-bezier(0.4, 0, 0.2, 1) 0.15s both;
    }

    .assea-loading.is-langsung-keluar .assea-loading__isi {
        animation: assea-isi-keluar 0.55s cubic-bezier(0.4, 0, 0.2, 1) 0.15s both;
    }

    @keyframes assea-overlay-keluar {
        from { opacity: 1; visibility: visible; }
        to { opacity: 0; visibility: hidden; }
    }

    @keyframes assea-isi-keluar {
        from { transform: scale(1); }
        to { transform: scale(1.06); }
    }

    .assea-loading__panggung {
        position: relative;
        width: 230px;
        height: 230px;
    }

    .assea-loading__animasi {
        position: absolute;
        inset: 0;
        opacity: 0;
        transition: opacity 0.2s ease;
    }

    .assea-loading__animasi.is-siap {
        opacity: 1;
    }

    .assea-loading__logo {
        position: absolute;
        left: 50%;
        top: 50%;
        width: 31%;
        height: 31%;
        overflow: hidden;
        border-radius: 9999px;
        background: #f7f7f7;
        opacity: 0;
        transform: translate(-50%, -50%) scale(0);
    }

    .assea-loading__logo img {
        position: absolute;
        left: 50%;
        top: 50%;
        width: 86%;
        max-width: none;
        height: auto;
        transform: translate(-50%, -50%);
    }

    .assea-loading.is-visible .assea-loading__logo {
        animation:
            assea-muncul 0.55s cubic-bezier(0.34, 1.56, 0.64, 1) var(--assea-tunda-muncul) forwards,
            assea-napas 3s ease-in-out var(--assea-tunda-napas) infinite;
    }

    .assea-loading__judul {
        margin: 0.875rem 0 0;
        font-weight: 600;
        color: #078B4B;
    }

    .dark .assea-loading__judul {
        color: #34C77B;
    }

    .assea-loading__teks {
        margin: 0.25rem 0 0;
        font-size: 0.875rem;
        color: rgb(82, 82, 91);
    }

    .dark .assea-loading__teks {
        color: rgb(212, 212, 216);
    }

    .assea-loading__titik span {
        opacity: 0;
        animation: assea-titik 1.2s infinite;
    }

    .assea-loading__titik span:nth-child(2) { animation-delay: 0.2s; }
    .assea-loading__titik span:nth-child(3) { animation-delay: 0.4s; }

    @keyframes assea-muncul {
        to { opacity: 1; transform: translate(-50%, -50%) scale(1); }
    }

    @keyframes assea-napas {
        0%, 100% { opacity: 1; transform: translate(-50%, -50%) scale(1); }
        50% { opacity: 1; transform: translate(-50%, -50%) scale(1.05); }
    }

    @keyframes assea-titik {
        50% { opacity: 1; }
    }

    @media (prefers-reduced-motion: reduce) {
        .assea-loading,
        .assea-loading.is-visible.is-keluar,
        .assea-loading__isi {
            transition: none;
        }

        .assea-loading.is-visible .assea-loading__logo {
            animation: none;
            opacity: 1;
            transform: translate(-50%, -50%);
        }

        .assea-loading__titik span {
            animation: none;
            opacity: 1;
        }

        .assea-loading.is-langsung-keluar,
        .assea-loading.is-langsung-keluar .assea-loading__isi {
            animation-duration: 0.01s;
            animation-delay: 0s;
        }
    }
</style>

<div
    id="assea-loading"
    class="assea-loading"
    role="status"
    aria-live="polite"
    aria-hidden="true"
    data-halaman="{{ request()->routeIs('filament.*.auth.login') ? 'login' : 'panel' }}"
    data-animasi="{{ $urlAnimasi }}"
>
    <div class="assea-loading__isi">
        <div class="assea-loading__panggung">
            <div class="assea-loading__animasi" data-loading-animasi></div>
            <div class="assea-loading__logo">
                <img src="{{ \App\Support\AsetLogo::logo('logo-koperasi-256.png') }}" alt="" width="256" height="256">
            </div>
        </div>

        <p class="assea-loading__judul">KSU Assea Lorgan Mandiri</p>
        <p class="assea-loading__teks">
            Sedang memuat data<span class="assea-loading__titik" aria-hidden="true"><span>.</span><span>.</span><span>.</span></span>
        </p>
    </div>
</div>

<script>
    (() => {
        const overlay = document.getElementById('assea-loading');
        const dimulaiPada = Number(sessionStorage.getItem('assea:login-loading'));

        if (overlay.dataset.halaman === 'login' || ! dimulaiPada) {
            return;
        }

        const detik = (Date.now() - dimulaiPada) / 1000;
        const gambar = sessionStorage.getItem('assea:login-loading-svg');

        sessionStorage.removeItem('assea:login-loading-svg');

        const wadah = overlay.querySelector('[data-loading-animasi]');

        if (gambar) {
            wadah.innerHTML = gambar;
            wadah.classList.add('is-siap');
        }

        overlay.style.setProperty('--assea-tunda-muncul', (0.9 - detik) + 's');
        overlay.style.setProperty('--assea-tunda-napas', (1.45 - detik) + 's');
        overlay.style.transition = 'none';

        // Data dashboard sudah dimuat server dan logo sudah tampil: langsung keluar lewat CSS tanpa menunggu JavaScript.
        if (gambar && detik >= 1.7) {
            sessionStorage.removeItem('assea:login-loading');
            overlay.classList.add('is-visible', 'is-langsung-keluar');
            overlay.addEventListener('animationend', function selesai(event) {
                if (event.target !== overlay) {
                    return;
                }

                overlay.removeEventListener('animationend', selesai);
                overlay.classList.remove('is-visible', 'is-langsung-keluar');
                overlay.setAttribute('aria-hidden', 'true');
                overlay.style.removeProperty('transition');
                wadah.replaceChildren();
                wadah.classList.remove('is-siap');
            });

            return;
        }

        overlay.classList.add('is-visible');
        requestAnimationFrame(() => requestAnimationFrame(() => overlay.style.removeProperty('transition')));
    })();
</script>

@vite('resources/js/loading-login.js')
