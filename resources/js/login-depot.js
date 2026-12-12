/**
 * Depot BBM 3D (three.js) sebagai latar panel merek di halaman login admin.
 * Hanya dimuat di layar laptop (≥1024px) yang mendukung WebGL; bila gagal, animasi Lottie tetap tampil.
 * Pengguna yang memilih "kurangi gerakan" melihat satu bingkai diam.
 */

const LEBAR_MINIMUM = 1024;

function dukungWebGL() {
    try {
        const kanvas = document.createElement('canvas');

        return !! (window.WebGLRenderingContext && (kanvas.getContext('webgl2') || kanvas.getContext('webgl')));
    } catch {
        return false;
    }
}

async function pasangDepot() {
    const wadah = document.querySelector('[data-depot-3d]');

    if (! wadah || wadah.dataset.terpasang || window.innerWidth < LEBAR_MINIMUM || ! dukungWebGL()) {
        return;
    }

    wadah.dataset.terpasang = '1';

    const THREE = await import('./depot-three.js');
    const panel = wadah.closest('.login-merek');
    const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const scene = new THREE.Scene();
    scene.fog = new THREE.Fog(0x0b8a4e, 50, 110);

    const camera = new THREE.PerspectiveCamera(38, 1, 0.1, 180);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.12;
    wadah.appendChild(renderer.domElement);

    scene.add(new THREE.HemisphereLight(0xeaf7ff, 0x647568, 2.0));
    const matahari = new THREE.DirectionalLight(0xfff3d8, 3.2);
    matahari.position.set(-16, 27, 18);
    matahari.castShadow = true;
    matahari.shadow.mapSize.set(1536, 1536);
    Object.assign(matahari.shadow.camera, { left: -32, right: 32, top: 32, bottom: -32 });
    matahari.shadow.bias = -0.00025;
    scene.add(matahari);

    const bahan = (color, metalness = 0, roughness = 0.55) => new THREE.MeshStandardMaterial({ color, metalness, roughness });
    const beton = bahan(0x9aa8a5, 0.15, 0.72);
    const putih = bahan(0xe9eee9, 0.38, 0.3);
    const hijau = bahan(0x08734c, 0.35, 0.3);
    const hijauTua = bahan(0x064c39, 0.25, 0.42);
    const baja = bahan(0x8d9b9d, 0.82, 0.27);
    const hitam = bahan(0x202629, 0.08, 0.8);
    const kaca = new THREE.MeshPhysicalMaterial({ color: 0x8ec8dc, metalness: 0.15, roughness: 0.12, transparent: true, opacity: 0.82 });
    const kuning = bahan(0xe7b83e, 0.25, 0.45);

    function buatTekstur(kanvas) {
        const tekstur = new THREE.CanvasTexture(kanvas);
        tekstur.colorSpace = THREE.SRGBColorSpace;
        tekstur.anisotropy = renderer.capabilities.getMaxAnisotropy();

        return tekstur;
    }

    /*
     * Lencana bundar logo koperasi (putih bercincin hijau). Logo bawaan dipotong ke area lambangnya
     * seperti komponen <x-logo>; logo unggahan pengaturan ditampilkan utuh.
     */
    const lencanaLogo = (() => {
        const kanvas = document.createElement('canvas');
        kanvas.width = 512;
        kanvas.height = 512;
        const kuas = kanvas.getContext('2d');
        kuas.fillStyle = '#ffffff';
        kuas.beginPath();
        kuas.arc(256, 256, 250, 0, Math.PI * 2);
        kuas.fill();

        const siap = new Promise((selesai) => {
            const gambar = new Image();
            gambar.onload = () => {
                kuas.save();
                kuas.beginPath();
                kuas.arc(256, 256, 232, 0, Math.PI * 2);
                kuas.clip();
                if (wadah.dataset.logoBawaan === '1') {
                    const sisi = gambar.naturalWidth / 2.644;
                    kuas.drawImage(gambar, sisi * 0.804, sisi * 0.244, sisi, sisi, 24, 24, 464, 464);
                } else {
                    const skala = Math.min(464 / gambar.naturalWidth, 464 / gambar.naturalHeight);
                    const w = gambar.naturalWidth * skala;
                    const h = gambar.naturalHeight * skala;
                    kuas.drawImage(gambar, 256 - w / 2, 256 - h / 2, w, h);
                }
                kuas.restore();
                kuas.lineWidth = 14;
                kuas.strokeStyle = '#08734c';
                kuas.beginPath();
                kuas.arc(256, 256, 243, 0, Math.PI * 2);
                kuas.stroke();
                selesai();
            };
            gambar.onerror = () => selesai();
            gambar.src = wadah.dataset.logo;
        });

        return { kanvas, siap };
    })();

    const teksturLencana = buatTekstur(lencanaLogo.kanvas);
    lencanaLogo.siap.then(() => {
        teksturLencana.needsUpdate = true;
    });
    const bahanLencana = new THREE.MeshStandardMaterial({
        map: teksturLencana, transparent: true, roughness: 0.4, metalness: 0.1,
        polygonOffset: true, polygonOffsetFactor: -2,
    });

    /** Lencana logo melengkung mengikuti dinding tangki; $arah = sudut (radian) di sekeliling tangki, 0 = menghadap +Z. */
    function tempelLencana(induk, r, y, ukuran, arah) {
        const busur = ukuran / r;
        const g = new THREE.CylinderGeometry(r * 1.012, r * 1.012, ukuran, 24, 1, true, arah - busur / 2, busur);
        mesh(induk, g, bahanLencana, [0, y, 0], false);
    }

    function mesh(induk, geometri, material, posisi, bayangan = true) {
        const m = new THREE.Mesh(geometri, material);
        m.position.set(...posisi);
        m.castShadow = bayangan;
        m.receiveShadow = true;
        induk.add(m);

        return m;
    }
    const balok = (induk, posisi, ukuran, material) => mesh(induk, new THREE.BoxGeometry(...ukuran), material, posisi);
    const silinder = (induk, posisi, rAtas, rBawah, tinggi, material, segmen = 48) => mesh(induk, new THREE.CylinderGeometry(rAtas, rBawah, tinggi, segmen), material, posisi);
    function batang(induk, a, b, r, material, segmen = 12) {
        const awal = new THREE.Vector3(...a);
        const akhir = new THREE.Vector3(...b);
        const arah = akhir.clone().sub(awal);
        const m = new THREE.Mesh(new THREE.CylinderGeometry(r, r, arah.length(), segmen), material);
        m.position.copy(awal).add(akhir).multiplyScalar(0.5);
        m.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), arah.normalize());
        m.castShadow = true;
        m.receiveShadow = true;
        induk.add(m);

        return m;
    }

    /* Tanah, apron beton, marka. */
    balok(scene, [0, -0.42, 0], [100, 0.7, 75], beton);
    balok(scene, [0, -0.035, 2], [66, 0.08, 34], bahan(0x697a78, 0.22, 0.32));
    const marka = bahan(0xf0e8cf, 0.05, 0.7);
    for (let x = -30; x <= 30; x += 6) {
        balok(scene, [x, 0.018, 16], [2.5, 0.025, 0.13], marka);
    }
    for (let z = -14; z <= 17; z += 5) {
        balok(scene, [-26, 0.025, z], [0.16, 0.035, 1.5], kuning);
        balok(scene, [26, 0.025, z], [0.16, 0.035, 1.5], kuning);
    }

    /* Bukit di kejauhan (ukuran tetap agar tampilan selalu sama). */
    for (let i = 0; i < 12; i++) {
        const bukit = mesh(scene, new THREE.SphereGeometry(1, 24, 16), bahan(i % 2 ? 0x6d9a79 : 0x7da582, 0, 0.95), [-38 + i * 7, 1, -31 - Math.sin(i) * 4], false);
        bukit.scale.set(9 + (i * 37 % 5), 3.5 + (i * 13 % 3) * 0.6, 3);
    }

    /* Tangki timbun. */
    function tangki(x, z, r, h) {
        const g = new THREE.Group();
        g.position.set(x, 0, z);
        scene.add(g);
        silinder(g, [0, h / 2, 0], r, r, h, putih, 64);
        silinder(g, [0, h + 0.08, 0], r * 0.98, r * 0.98, 0.16, hijau, 64);
        mesh(g, new THREE.ConeGeometry(r * 0.98, 0.52, 64), putih, [0, h + 0.38, 0]);
        silinder(g, [0, 0.18, 0], r * 1.025, r * 1.025, 0.22, baja, 64);
        silinder(g, [0, h * 0.68, 0], r * 1.006, r * 1.006, 0.42, hijau, 64);
        // Satu logo per tangki, di antara pita hijau dan atap, menghadap ke depan (+Z) dan tidak terkena tangga.
        const atasPita = h * 0.68 + 0.21;
        const ukuranLogo = Math.min(r * 0.7, (h - atasPita) * 0.8);
        tempelLencana(g, r, (atasPita + h) / 2, ukuranLogo, 0);
        const tinggiPagar = h + 0.55;
        for (let j = 0; j < 32; j++) {
            const a = j / 32 * Math.PI * 2;
            const px = Math.cos(a) * r * 0.94;
            const pz = Math.sin(a) * r * 0.94;
            batang(g, [px, tinggiPagar - 0.28, pz], [px, tinggiPagar + 0.18, pz], 0.035, kuning, 8);
        }
        const titik = [];
        for (let j = 0; j <= 96; j++) {
            const a = j / 96 * Math.PI * 2;
            titik.push(new THREE.Vector3(Math.cos(a) * r * 0.94, tinggiPagar + 0.18, Math.sin(a) * r * 0.94));
        }
        g.add(new THREE.Line(new THREE.BufferGeometry().setFromPoints(titik), new THREE.LineBasicMaterial({ color: 0xe9bd4b })));
        const lx = r * 0.72;
        batang(g, [lx, 0.3, r * 0.72], [lx, h + 0.55, r * 0.72], 0.055, baja);
        for (let y = 0.6; y < h + 0.4; y += 0.48) {
            batang(g, [lx - 0.32, y, r * 0.72], [lx + 0.32, y, r * 0.72], 0.035, baja, 8);
        }
    }
    tangki(-10, -8, 3.1, 9);
    tangki(-1, -11, 2.45, 7);
    tangki(8, -9, 3.7, 11);
    tangki(17, -10, 2.8, 8);
    tangki(23, -2, 2.1, 6);

    /* Rak pipa. */
    for (const y of [2.1, 3.0, 3.9]) {
        batang(scene, [-25, y, -5], [25, y, -5], 0.13, hijau, 16);
        for (let x = -23; x <= 23; x += 5) {
            batang(scene, [x, 0.1, -5], [x, y + 0.3, -5], 0.12, baja, 12);
        }
    }
    for (let x = -22; x <= 22; x += 5) {
        batang(scene, [x, 3.9, -5], [x, 3.9, 3], 0.12, hijau, 16);
        batang(scene, [x, 3.9, 3], [x, 0.35, 3], 0.12, baja, 16);
    }

    /* Kanopi pengisian. */
    balok(scene, [4, 6.1, 5], [18, 0.35, 8], hijau);
    balok(scene, [4, 6.32, 5], [17.5, 0.12, 7.5], putih);
    for (const x of [-4, 4, 12]) {
        for (const z of [2, 8]) {
            batang(scene, [x, 0.15, z], [x, 6, z], 0.16, baja);
        }
    }
    for (const x of [-2, 4, 10]) {
        batang(scene, [x, 5.9, 1.8], [x, 5.9, 8.2], 0.09, kuning);
    }
    for (const x of [0, 5, 10]) {
        batang(scene, [x, 5.75, 4], [x, 3.1, 4], 0.09, hitam, 12);
        batang(scene, [x, 3.1, 4], [x + 0.65, 2.7, 4], 0.09, hitam, 12);
    }

    /* Kantor depot. */
    balok(scene, [-19, 1.7, 8], [7, 3.4, 5], putih);
    balok(scene, [-19, 3.48, 8], [7.4, 0.22, 5.4], hijau);
    balok(scene, [-19, 1.9, 5.47], [3.3, 1.45, 0.06], kaca);
    balok(scene, [-21.3, 1.7, 5.44], [0.1, 2.7, 0.08], hijau);
    balok(scene, [-16.7, 1.7, 5.44], [0.1, 2.7, 0.08], hijau);

    /* Tiang pengaman. */
    for (let x = -1; x <= 13; x += 2) {
        silinder(scene, [x, 0.58, 9.5], 0.13, 0.13, 1.1, kuning, 16);
        silinder(scene, [x, 0.15, 9.5], 0.2, 0.2, 0.18, hitam, 16);
    }

    /* Truk tangki: "truk" berjalan, "badan" mengangguk, roda berputar sesuai jarak tempuh. Arah maju = +X. */
    const AWAL_X = -44;
    const BERHENTI_X = 1.5;
    const AKHIR_X = 44;
    const truk = new THREE.Group();
    truk.position.set(AWAL_X, 0, 5.1);
    scene.add(truk);
    const badan = new THREE.Group();
    badan.position.y = 0.1;
    truk.add(badan);

    balok(badan, [0, 1.05, 0], [10, 0.42, 2.15], hitam);
    balok(badan, [-1.35, 1.4, 0], [6.5, 0.18, 1.95], baja);
    mesh(badan, new THREE.CylinderGeometry(1.05, 1.05, 6.0, 64), putih, [-1.2, 2.55, 0]).rotation.z = Math.PI / 2;
    for (const x of [-4.15, 1.75]) {
        mesh(badan, new THREE.SphereGeometry(1.04, 40, 24), putih, [x, 2.55, 0]).rotation.z = Math.PI / 2;
    }
    const strip = mesh(badan, new THREE.CylinderGeometry(1.065, 1.065, 5.65, 64), hijau, [-1.2, 1.98, 0]);
    strip.rotation.z = Math.PI / 2;
    strip.scale.set(1, 0.18, 1);
    const lapisPutih = mesh(badan, new THREE.CylinderGeometry(1.075, 1.075, 5.55, 64), putih, [-1.2, 2.63, 0]);
    lapisPutih.rotation.z = Math.PI / 2;
    lapisPutih.scale.set(1, 0.72, 1);

    /* Label truk: lencana logo koperasi di kiri, nama koperasi di kanan; dipasang di kedua sisi tangki. */
    const kanvasLabel = document.createElement('canvas');
    kanvasLabel.width = 1500;
    kanvasLabel.height = 300;
    const teksturLabel = buatTekstur(kanvasLabel);
    function gambarLabel() {
        const kuas = kanvasLabel.getContext('2d');
        kuas.clearRect(0, 0, 1500, 300);
        kuas.drawImage(lencanaLogo.kanvas, 10, 10, 280, 280);
        kuas.textAlign = 'center';
        kuas.fillStyle = '#08734c';
        kuas.font = '900 104px Arial';
        kuas.fillText('KSU ASSEA', 890, 128);
        kuas.fillStyle = '#163c31';
        kuas.font = '900 84px Arial';
        kuas.fillText('LORGAN MANDIRI', 890, 232);
        teksturLabel.needsUpdate = true;
    }
    gambarLabel();
    lencanaLogo.siap.then(gambarLabel);
    const bahanLabel = new THREE.MeshBasicMaterial({ map: teksturLabel, transparent: true, depthWrite: false });
    for (const sisi of [1, -1]) {
        const label = new THREE.Mesh(new THREE.PlaneGeometry(5.5, 1.1), bahanLabel);
        label.position.set(-1.15, 2.68, sisi * 1.08);
        label.rotation.y = sisi === 1 ? 0 : Math.PI;
        badan.add(label);
    }

    balok(badan, [4.05, 1.95, 0], [2.55, 1.85, 2.05], hijau);
    balok(badan, [4.1, 2.93, 0], [2.65, 0.18, 2.12], putih);
    balok(badan, [5.13, 2.22, 0.02], [0.09, 0.94, 1.63], kaca);
    balok(badan, [4.12, 2.35, 1.04], [1.05, 0.75, 0.06], kaca);
    balok(badan, [4.12, 2.35, -1.04], [1.05, 0.75, 0.06], kaca);
    balok(badan, [5.38, 1.15, 0], [0.3, 0.25, 2.25], baja);
    const lampu = new THREE.MeshStandardMaterial({ color: 0xffe9a4, emissive: 0xffd36b, emissiveIntensity: 0.6, roughness: 0.2 });
    const lampuRem = new THREE.MeshStandardMaterial({ color: 0x7a1a1a, emissive: 0xff2a2a, emissiveIntensity: 0, roughness: 0.3 });
    for (const z of [-0.72, 0.72]) {
        balok(badan, [5.42, 1.68, z], [0.12, 0.28, 0.36], lampu);
        balok(badan, [-5.03, 1.2, z * 1.2], [0.08, 0.22, 0.3], lampuRem);
    }
    for (const z of [-1.25, 1.25]) {
        batang(badan, [4.6, 2.45, z * 0.75], [4.85, 2.8, z], 0.045, hitam, 8);
        balok(badan, [4.9, 2.82, z], [0.18, 0.28, 0.12], baja);
    }
    balok(badan, [0, 0.82, 1.12], [8.7, 0.16, 0.12], baja);
    balok(badan, [0, 0.82, -1.12], [8.7, 0.16, 0.12], baja);
    silinder(badan, [-1.3, 3.63, 0], 0.25, 0.25, 0.18, baja, 24);
    silinder(badan, [-1.3, 3.78, 0], 0.16, 0.16, 0.14, hijau, 24);
    batang(badan, [-3.6, 3.55, 0], [-3.6, 3.95, 0], 0.07, baja);

    /* Roda: ban berporos Z, dengan kembang ban, jari-jari pelek, dan baut. */
    const JARI_RODA = 0.68;
    const roda = [];
    const kembang = bahan(0x111518, 0.05, 0.9);
    function pasangRoda(x, z) {
        const poros = new THREE.Group();
        poros.position.set(x, JARI_RODA + 0.1, z);
        truk.add(poros);
        const luar = z > 0 ? 1 : -1;
        mesh(poros, new THREE.CylinderGeometry(JARI_RODA, JARI_RODA, 0.38, 48), hitam, [0, 0, 0]).rotation.x = Math.PI / 2;
        for (let i = 0; i < 16; i++) {
            const a = i / 16 * Math.PI * 2;
            mesh(poros, new THREE.BoxGeometry(0.1, 0.05, 0.4), kembang, [Math.cos(a) * (JARI_RODA + 0.01), Math.sin(a) * (JARI_RODA + 0.01), 0], false).rotation.z = a + Math.PI / 2;
        }
        mesh(poros, new THREE.CylinderGeometry(0.39, 0.39, 0.405, 32), baja, [0, 0, 0]).rotation.x = Math.PI / 2;
        for (let i = 0; i < 5; i++) {
            const a = i / 5 * Math.PI * 2;
            mesh(poros, new THREE.BoxGeometry(0.5, 0.07, 0.03), hijauTua, [Math.cos(a) * 0.17, Math.sin(a) * 0.17, luar * 0.21], false).rotation.z = a;
        }
        mesh(poros, new THREE.CylinderGeometry(0.13, 0.13, 0.42, 24), hijau, [0, 0, 0]).rotation.x = Math.PI / 2;
        for (let i = 0; i < 8; i++) {
            const a = i * Math.PI / 4;
            mesh(poros, new THREE.SphereGeometry(0.04, 10, 8), kuning, [Math.cos(a) * 0.3, Math.sin(a) * 0.3, luar * 0.215], false);
        }
        roda.push(poros);
    }
    [-3.3, -0.7, 3.55].forEach((x) => {
        pasangRoda(x, 1.13);
        pasangRoda(x, -1.13);
    });

    /* Uap ventilasi: hanya saat pengisian. */
    const uap = [];
    for (let i = 0; i < 6; i++) {
        const m = mesh(badan, new THREE.SphereGeometry(0.16, 14, 12), new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0, depthWrite: false }), [-1.3, 3.95, 0], false);
        uap.push(m);
    }

    /* Pepohonan. */
    const daun = bahan(0x397d4d, 0, 0.9);
    const kayu = bahan(0x72563b, 0, 0.9);
    for (const [x, z] of [[-27, -2], [-27, 12], [28, 11], [28, -7], [-13, 15], [19, 14]]) {
        silinder(scene, [x, 1, z], 0.16, 0.23, 2, kayu, 10);
        for (let k = 0; k < 7; k++) {
            const a = k / 7 * Math.PI * 2;
            const helai = mesh(scene, new THREE.ConeGeometry(0.42, 2.4, 7), daun, [x + Math.cos(a) * 0.65, 2.45, z + Math.sin(a) * 0.65]);
            helai.rotation.z = Math.cos(a) * 0.65;
            helai.rotation.x = Math.sin(a) * 0.65;
        }
    }

    const cahayaIsi = new THREE.PointLight(0xd4efff, 65, 42, 2);
    cahayaIsi.position.set(0, 12, 12);
    scene.add(cahayaIsi);

    /* Lintasan truk sebagai fungsi waktu: melaju → mengerem → mengisi → mulai jalan → keluar. */
    const V = 5.2;
    const T_REM = 3.4;
    const T_GAS = 3.4;
    const JARAK_REM = V * T_REM / 2;
    const JARAK_GAS = V * T_GAS / 2;
    const T_ISI = 6;
    const P1 = (BERHENTI_X - JARAK_REM - AWAL_X) / V;
    const P2 = P1 + T_REM;
    const P3 = P2 + T_ISI;
    const P4 = P3 + T_GAS;
    const SIKLUS = P4 + (AKHIR_X - BERHENTI_X - JARAK_GAS) / V;

    function keadaanTruk(t) {
        if (t < P1) {
            return { x: AWAL_X + V * t, a: 0, isi: 0 };
        }
        if (t < P2) {
            const u = (t - P1) / T_REM;

            return { x: BERHENTI_X - JARAK_REM + V * T_REM * (u / 2 + Math.sin(Math.PI * u) / (2 * Math.PI)), a: -V * Math.PI / (2 * T_REM) * Math.sin(Math.PI * u), isi: 0 };
        }
        if (t < P3) {
            return { x: BERHENTI_X, a: 0, isi: Math.sin(Math.PI * (t - P2) / T_ISI) };
        }
        if (t < P4) {
            const u = (t - P3) / T_GAS;

            return { x: BERHENTI_X + V * T_GAS * (u / 2 - Math.sin(Math.PI * u) / (2 * Math.PI)), a: V * Math.PI / (2 * T_GAS) * Math.sin(Math.PI * u), isi: 0 };
        }

        return { x: BERHENTI_X + JARAK_GAS + V * (t - P4), a: 0, isi: 0 };
    }

    /* Kamera mengorbit pelan mengelilingi depot. Gambar digeser ke bawah agar teks di atas tetap terbaca. */
    const PUSAT = new THREE.Vector3(1, 2.5, 0);
    const JARAK_KAMERA = 60;
    const TINGGI_KAMERA = 25;
    let sudut = 0.62;

    function aturKamera() {
        camera.position.set(PUSAT.x + Math.sin(sudut) * JARAK_KAMERA, TINGGI_KAMERA, PUSAT.z + Math.cos(sudut) * JARAK_KAMERA);
        camera.lookAt(PUSAT);
    }

    function aturUkuran() {
        const lebar = wadah.clientWidth;
        const tinggi = wadah.clientHeight;
        if (! lebar || ! tinggi) {
            return;
        }
        renderer.setSize(lebar, tinggi, false);
        camera.aspect = lebar / tinggi;
        camera.setViewOffset(lebar, tinggi, 0, -tinggi * 0.3, lebar, tinggi);
        camera.updateProjectionMatrix();
    }
    new ResizeObserver(aturUkuran).observe(wadah);
    aturUkuran();

    let waktu = kurangiGerak ? P2 + 1 : 0;
    let xTerakhir = keadaanTruk(waktu).x;
    let angguk = 0;
    let nyalaRem = 0;

    function perbarui(dt) {
        waktu = (waktu + dt) % SIKLUS;
        const k = keadaanTruk(waktu);
        truk.position.x = k.x;

        let dx = k.x - xTerakhir;
        if (Math.abs(dx) > 5) {
            dx = 0;
        }
        xTerakhir = k.x;
        roda.forEach((r) => {
            r.rotation.z -= dx / JARI_RODA;
        });

        const faktor = Math.min(1, dt * 6);
        angguk += (k.a * 0.012 - angguk) * faktor;
        badan.rotation.z = angguk;
        badan.position.y = 0.1 + (k.isi > 0 ? 0.012 * Math.sin(waktu * 9) : 0);

        nyalaRem += ((k.a < -0.05 ? 2.2 : 0) - nyalaRem) * Math.min(1, dt * 8);
        lampuRem.emissiveIntensity = nyalaRem;

        uap.forEach((p, i) => {
            const f = (waktu * 0.45 + i / uap.length) % 1;
            p.position.set(-1.3 + f * 0.25, 3.95 + f * 1.4, 0);
            const s = 0.6 + f * 1.4;
            p.scale.set(s, s, s);
            p.material.opacity = 0.32 * Math.sin(Math.PI * f) * k.isi;
        });

        sudut += dt * 0.045;
        aturKamera();
    }

    panel?.classList.add('login-merek--3d');

    if (kurangiGerak) {
        perbarui(0);
        renderer.render(scene, camera);
        new ResizeObserver(() => renderer.render(scene, camera)).observe(wadah);

        return;
    }

    const jam = new THREE.Clock();
    renderer.setAnimationLoop(() => {
        perbarui(Math.min(jam.getDelta(), 1 / 20));
        renderer.render(scene, camera);
    });

    /* Hentikan render saat halaman ditinggalkan (mis. setelah login berhasil). */
    window.addEventListener('pagehide', () => {
        renderer.setAnimationLoop(null);
        renderer.dispose();
    }, { once: true });
}

pasangDepot();
