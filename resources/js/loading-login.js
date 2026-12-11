import lottie from 'lottie-web/build/player/lottie_light';

/**
 * Overlay animasi loading setelah tombol login diklik.
 *
 * Halaman login : tampil hanya setelah aksi `authenticate` berhasil (server membalas redirect). Saat halaman ditinggalkan,
 *                 gambar SVG terakhir disimpan supaya halaman berikutnya bisa menampilkannya tanpa menggambar ulang.
 * Halaman panel : bila datang dari login, skrip inline di Blade memasang gambar tersebut sejak paint pertama.
 *                 Data dashboard sudah dimuat server, jadi overlay langsung keluar lewat transisi CSS (dijalankan
 *                 compositor, tetap mulus walau JavaScript halaman sedang sibuk). Hanya bila login sangat cepat,
 *                 animasi Lottie dilanjutkan dulu sampai logo selesai muncul.
 */

const KUNCI_MULAI = 'assea:login-loading';
const KUNCI_DATA = 'assea:login-loading-data';
const KUNCI_GAMBAR = 'assea:login-loading-svg';
const JEDA_SEBELUM_KELUAR_MS = 120;
const FPS = 60;
const FRAME_AKHIR_INTRO = 300;
const FRAME_LOOP = [120, 300];
const TAMPIL_MINIMUM_MS = 1700;
const BATAS_MAKSIMUM_MS = 15000;
const DURASI_KELUAR_MS = 550;

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

let animasi = null;
let janjiData = null;
let batasWaktu = null;
let sedangMenyelesaikan = false;

const ambilOverlay = () => document.getElementById('assea-loading');

/**
 * Data animasi disimpan di sessionStorage supaya halaman berikutnya bisa langsung menggambar tanpa menunggu jaringan.
 */
function ambilData(url) {
    if (janjiData) {
        return janjiData;
    }

    const tersimpan = sessionStorage.getItem(KUNCI_DATA);

    if (tersimpan) {
        try {
            const { url: urlTersimpan, data } = JSON.parse(tersimpan);

            if (urlTersimpan === url) {
                janjiData = Promise.resolve(data);

                return janjiData;
            }
        } catch {
            // Cache rusak: ambil ulang dari server.
        }

        sessionStorage.removeItem(KUNCI_DATA);
    }

    janjiData = fetch(url, { credentials: 'same-origin' })
        .then((response) => response.json())
        .then((data) => {
            try {
                sessionStorage.setItem(KUNCI_DATA, JSON.stringify({ url, data }));
            } catch {
                // Kuota sessionStorage penuh: cukup lewati cache.
            }

            return data;
        });

    return janjiData;
}

function frameSejak(dimulaiPada) {
    return Math.max(0, ((Date.now() - dimulaiPada) / 1000) * FPS);
}

async function putarAnimasi(overlay, dimulaiPada) {
    const instance = await bangunAnimasi(overlay);

    if (! instance || ! overlay.classList.contains('is-visible')) {
        return;
    }

    if (reduceMotion) {
        instance.goToAndStop(FRAME_LOOP[0], true);

        return;
    }

    const frame = frameSejak(dimulaiPada);

    if (frame < FRAME_AKHIR_INTRO - 1) {
        instance.loop = false;
        instance.playSegments([Math.floor(frame), FRAME_AKHIR_INTRO], true);
    } else {
        const panjangLoop = FRAME_LOOP[1] - FRAME_LOOP[0];

        instance.loop = true;
        instance.playSegments(FRAME_LOOP, true);
        instance.goToAndPlay((frame - FRAME_LOOP[0]) % panjangLoop, true);
    }
}

/**
 * Membangun animasi Lottie (DOM SVG + keyframe) sekali saja. Di halaman login dipanggil saat idle,
 * jadi klik tombol Masuk tinggal memutar animasi yang sudah siap.
 */
async function bangunAnimasi(overlay) {
    const wadah = overlay.querySelector('[data-loading-animasi]');

    if (! wadah) {
        return null;
    }

    if (animasi?.wrapper === wadah) {
        return animasi;
    }

    const data = await ambilData(overlay.dataset.animasi);

    if (animasi?.wrapper === wadah) {
        return animasi;
    }

    wadah.replaceChildren();

    const instance = lottie.loadAnimation({
        container: wadah,
        renderer: 'svg',
        loop: false,
        autoplay: false,
        animationData: data,
        rendererSettings: { progressiveLoad: false, hideOnTransparent: true },
    });

    instance.addEventListener('complete', () => {
        instance.loop = true;
        instance.playSegments(FRAME_LOOP, true);
    });

    animasi = instance;
    wadah.classList.add('is-siap');

    return instance;
}

/**
 * Menyamakan animasi CSS logo dengan waktu sejak tombol diklik (delay negatif = lanjut dari tengah animasi).
 */
function setelWaktuLogo(overlay, dimulaiPada) {
    const detik = (Date.now() - dimulaiPada) / 1000;

    overlay.style.setProperty('--assea-tunda-muncul', `${0.9 - detik}s`);
    overlay.style.setProperty('--assea-tunda-napas', `${1.45 - detik}s`);
}

function tampilkan(dimulaiPada) {
    const overlay = ambilOverlay();

    if (! overlay) {
        return;
    }

    if (! overlay.classList.contains('is-visible')) {
        setelWaktuLogo(overlay, dimulaiPada);
    }

    overlay.classList.remove('is-keluar');
    overlay.classList.add('is-visible');
    overlay.setAttribute('aria-hidden', 'false');

    clearTimeout(batasWaktu);
    batasWaktu = setTimeout(sembunyikan, BATAS_MAKSIMUM_MS);

    putarAnimasi(overlay, dimulaiPada);
}

function sembunyikan() {
    const overlay = ambilOverlay();

    sessionStorage.removeItem(KUNCI_MULAI);
    clearTimeout(batasWaktu);

    const animasiLama = animasi;
    const tetapSiap = overlay?.dataset.halaman === 'login';

    if (! tetapSiap) {
        animasi = null;
    }

    if (! overlay) {
        animasiLama?.destroy();

        return;
    }

    overlay.classList.add('is-keluar');
    overlay.setAttribute('aria-hidden', 'true');

    setTimeout(() => {
        overlay.classList.remove('is-visible', 'is-keluar');

        if (tetapSiap) {
            // Login gagal: simpan animasi yang sudah dibangun, kembalikan ke awal untuk percobaan berikutnya.
            animasiLama?.goToAndStop(0, true);

            return;
        }

        overlay.querySelector('[data-loading-animasi]')?.classList.remove('is-siap');
        animasiLama?.destroy();
    }, DURASI_KELUAR_MS);
}

function selesaikanSetelahHalamanDimuat() {
    const overlay = ambilOverlay();
    const dimulaiPada = Number(sessionStorage.getItem(KUNCI_MULAI));

    if (! overlay || overlay.dataset.halaman === 'login' || ! dimulaiPada || sedangMenyelesaikan) {
        return;
    }

    sedangMenyelesaikan = true;

    const sisaWaktu = TAMPIL_MINIMUM_MS - (Date.now() - dimulaiPada);
    const punyaGambar = overlay.querySelector('[data-loading-animasi]')?.classList.contains('is-siap');

    if (sisaWaktu > 0 || ! punyaGambar) {
        tampilkan(dimulaiPada);
    } else {
        overlay.classList.add('is-visible');
        overlay.setAttribute('aria-hidden', 'false');
    }

    const selesai = () => {
        setTimeout(() => {
            sedangMenyelesaikan = false;
            sembunyikan();
        }, Math.max(JEDA_SEBELUM_KELUAR_MS, sisaWaktu));
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', selesai, { once: true });
    } else {
        selesai();
    }
}

/**
 * Menyimpan gambar SVG terakhir tepat saat halaman login ditinggalkan (setelah server selesai menyiapkan dashboard).
 */
function simpanGambarTerakhir() {
    const overlay = ambilOverlay();
    const wadah = overlay?.querySelector('[data-loading-animasi]');

    const sedangTampil = overlay?.classList.contains('is-visible') && ! overlay.classList.contains('is-keluar');

    if (! overlay || overlay.dataset.halaman !== 'login' || ! sedangTampil || ! wadah?.querySelector('svg')) {
        return;
    }

    try {
        sessionStorage.setItem(KUNCI_GAMBAR, wadah.innerHTML);
    } catch {
        // Kuota penuh: halaman berikutnya akan menggambar ulang lewat Lottie.
    }
}

function pasangHookLogin() {
    window.Livewire.hook('commit', ({ commit, succeed, fail }) => {
        const overlay = ambilOverlay();
        const adalahLogin = (commit?.calls ?? []).some((call) => call.method === 'authenticate');

        if (! overlay || overlay.dataset.halaman !== 'login' || ! adalahLogin) {
            return;
        }

        // Animasi hanya untuk login yang berhasil: server membalas dengan redirect ke dashboard.
        // Login gagal (username/kata sandi salah, akun nonaktif, dsb.) tidak membalas redirect, jadi overlay tidak muncul.
        succeed(({ effects }) => {
            if (! effects?.redirect) {
                return;
            }

            const dimulaiPada = Date.now();

            sessionStorage.setItem(KUNCI_MULAI, String(dimulaiPada));
            tampilkan(dimulaiPada);
        });
    });
}

function siapkanHalamanLogin() {
    const overlay = ambilOverlay();

    if (overlay?.dataset.halaman === 'login') {
        sessionStorage.removeItem(KUNCI_MULAI);
        sessionStorage.removeItem(KUNCI_GAMBAR);

        const saatIdle = window.requestIdleCallback ?? ((callback) => setTimeout(callback, 200));

        saatIdle(() => bangunAnimasi(overlay));
    }
}

window.addEventListener('pagehide', simpanGambarTerakhir);

if (window.Livewire) {
    pasangHookLogin();
} else {
    document.addEventListener('livewire:init', pasangHookLogin, { once: true });
}

siapkanHalamanLogin();
selesaikanSetelahHalamanDimuat();

document.addEventListener('livewire:navigated', () => {
    siapkanHalamanLogin();
    selesaikanSetelahHalamanDimuat();
});
