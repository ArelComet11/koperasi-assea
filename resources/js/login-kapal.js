import lottie from 'lottie-web/build/player/lottie_light';

/** Memutar animasi kapal di panel merek halaman login. Pengguna yang memilih kurangi gerakan melihat gambar diam. */
function pasangAnimasiKapal() {
    const wadah = document.querySelector('[data-animasi-kapal]');

    if (! wadah || wadah.dataset.terpasang) {
        return;
    }

    wadah.dataset.terpasang = '1';

    const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const animasi = lottie.loadAnimation({
        container: wadah,
        renderer: 'svg',
        loop: ! kurangiGerak,
        autoplay: ! kurangiGerak,
        path: wadah.dataset.animasiKapal,
        rendererSettings: { preserveAspectRatio: 'xMidYMid meet' },
    });

    if (kurangiGerak) {
        animasi.addEventListener('DOMLoaded', () => animasi.goToAndStop(0, true));
    }
}

pasangAnimasiKapal();
document.addEventListener('livewire:navigated', pasangAnimasiKapal);
