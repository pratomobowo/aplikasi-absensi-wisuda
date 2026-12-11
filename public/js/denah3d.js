/* Denah 3D ruang wisuda: data dari #d3-data (resources/denah/acara-{id}.json). */
(function () {
    'use strict';

    const dataEl = document.getElementById('d3-data');
    const kanvas = document.getElementById('d3-kanvas');
    if (!dataEl || !kanvas || !window.THREE) return;

    const { denah: D, acara: NAMA_ACARA, kampus: KAMPUS, cari: URL_CARI } = JSON.parse(dataEl.textContent);
    const T = window.THREE;
    if (T.ColorManagement) T.ColorManagement.legacyMode = false;
    const wadah = kanvas.parentElement;
    const S = D.skala, [CX, CY] = D.pusat;
    const wx = (px) => (px - CX) * S;
    const wz = (py) => (py - CY) * S;
    const HP = matchMedia('(max-width: 640px)').matches;
    const KURANGI = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const gabung = (gs) => T.BufferGeometryUtils.mergeBufferGeometries(gs);

    // ---------- Renderer, kamera, cahaya ----------
    const renderer = new T.WebGLRenderer({ canvas: kanvas, antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, HP ? 1.5 : 1.75));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = T.PCFSoftShadowMap;
    renderer.outputEncoding = T.sRGBEncoding;
    renderer.toneMapping = T.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;

    const scene = new T.Scene();
    scene.background = new T.Color('#efe9df');
    scene.fog = new T.Fog('#efe9df', 90, 190);

    const camera = new T.PerspectiveCamera(HP ? 50 : 40, 1, 0.3, 400);
    const controls = new T.OrbitControls(camera, kanvas);
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.maxPolarAngle = Math.PI * 0.46;
    controls.minDistance = 3;
    controls.maxDistance = 130;
    controls.screenSpacePanning = false;

    scene.add(new T.HemisphereLight('#fff8ef', '#b6a691', 0.85));
    const matahari = new T.DirectionalLight('#fff1dc', 0.9);
    matahari.position.set(-35, 70, 30);
    matahari.castShadow = true;
    matahari.shadow.mapSize.set(HP ? 1024 : 2048, HP ? 1024 : 2048);
    Object.assign(matahari.shadow.camera, { left: -60, right: 60, top: 38, bottom: -38, near: 1, far: 180 });
    matahari.shadow.bias = -0.0004;
    scene.add(matahari);

    const bahan = (warna, opsi = {}) => new T.MeshStandardMaterial(Object.assign({ color: warna, roughness: 0.75, metalness: 0 }, opsi));
    const M = {
        kayu: bahan('#5a4334', { roughness: 0.6 }),
        kayuGelap: bahan('#3a2e28', { roughness: 0.55 }),
        merah: bahan('#932429', { roughness: 0.7 }),
        maroon: bahan('#6d1d22', { roughness: 0.5 }),
        hitam: bahan('#232325', { roughness: 0.45 }),
        logam: bahan('#9aa0a6', { roughness: 0.35, metalness: 0.7 }),
        putih: bahan('#f7f5f1', { roughness: 0.9 }),
        kain: bahan('#fbfaf7', { roughness: 1 }),
        partisi: bahan('#f3b184', { roughness: 0.85 }),
        emas: bahan('#c9a24a', { roughness: 0.35, metalness: 0.6 }),
    };

    function pasang(mesh, bayangan = true) {
        mesh.castShadow = bayangan;
        mesh.receiveShadow = true;
        scene.add(mesh);
        return mesh;
    }
    function balok(x1, y1, x2, y2, tinggi, material, alas = 0) {
        const m = new T.Mesh(new T.BoxGeometry(Math.abs(x2 - x1) * S, tinggi, Math.abs(y2 - y1) * S), material);
        m.position.set(wx((x1 + x2) / 2), alas + tinggi / 2, wz((y1 + y2) / 2));
        return pasang(m);
    }
    function kanvasTeks(w, h, gambar) {
        const c = document.createElement('canvas');
        c.width = w; c.height = h;
        gambar(c.getContext('2d'), w, h);
        const t = new T.CanvasTexture(c);
        t.encoding = T.sRGBEncoding;
        t.anisotropy = renderer.capabilities.getMaxAnisotropy();
        return t;
    }

    // ---------- Lantai karpet + jalur alur ----------
    const [LX1, LY1, LX2, LY2] = D.lantai;
    const KL = 2;
    const teksturLantai = kanvasTeks((LX2 - LX1) * KL, (LY2 - LY1) * KL, (g, w, h) => {
        g.fillStyle = '#d8ccb9';
        g.fillRect(0, 0, w, h);
        for (let i = 0; i < 9000; i++) {
            g.fillStyle = Math.random() < 0.5 ? 'rgba(255,255,255,.05)' : 'rgba(80,60,40,.05)';
            g.fillRect(Math.random() * w, Math.random() * h, 3, 3);
        }
        g.strokeStyle = 'rgba(120,95,70,.18)';
        g.lineWidth = 6;
        g.strokeRect(8, 8, w - 16, h - 16);
        const P = (x, y) => [(x - LX1) * KL, (y - LY1) * KL];
        // Jalur alur sebagai pita tipis di lantai; panah bergerak digambar terpisah.
        for (const a of D.alur || []) {
            g.strokeStyle = a.jenis === 'naik' ? 'rgba(31,157,74,.28)' : 'rgba(198,40,40,.28)';
            g.lineWidth = 34; g.lineCap = 'round'; g.lineJoin = 'round';
            g.beginPath();
            a.titik.filter(([, , h]) => !h).forEach(([x, y], i) => (i ? g.lineTo(...P(x, y)) : g.moveTo(...P(x, y))));
            g.stroke();
        }
    });
    const lantai = new T.Mesh(new T.PlaneGeometry((LX2 - LX1) * S, (LY2 - LY1) * S), new T.MeshStandardMaterial({ map: teksturLantai, roughness: 1 }));
    lantai.rotation.x = -Math.PI / 2;
    lantai.position.set(wx((LX1 + LX2) / 2), 0, wz((LY1 + LY2) / 2));
    lantai.receiveShadow = true;
    scene.add(lantai);

    // ---------- Panggung ----------
    const P = D.panggung;
    const TP = P.tinggi;
    const panggung = new T.Mesh(
        new T.BoxGeometry((P.x2 - P.x1) * S, TP, (P.y2 - P.y1) * S),
        [M.merah, M.merah, M.kayuGelap, M.kayuGelap, M.merah, M.merah]
    );
    panggung.position.set(wx((P.x1 + P.x2) / 2), TP / 2, wz((P.y1 + P.y2) / 2));
    pasang(panggung);
    balok(P.x2 - 1.2, P.y1, P.x2, P.y2, 0.05, M.emas, TP - 0.12);
    for (const [ya, yb] of P.tangga) {
        for (let i = 0; i < 3; i++) balok(P.x2 + i * 8, ya, P.x2 + (i + 1) * 8, yb, TP * (3 - i) / 4, M.kayuGelap);
        balok(P.x2, ya - 1, P.x2 + 24, ya + 1, 0.9, M.emas, 0.2);
        balok(P.x2, yb - 1, P.x2 + 24, yb + 1, 0.9, M.emas, 0.2);
    }

    // Backdrop di belakang panggung.
    const tBackdrop = kanvasTeks(2048, 640, (g, w, h) => {
        const gr = g.createLinearGradient(0, 0, w, h);
        gr.addColorStop(0, '#5a1418'); gr.addColorStop(0.55, '#932429'); gr.addColorStop(1, '#5a1418');
        g.fillStyle = gr; g.fillRect(0, 0, w, h);
        g.strokeStyle = 'rgba(232,196,110,.65)'; g.lineWidth = 6;
        g.strokeRect(28, 28, w - 56, h - 56);
        g.fillStyle = '#f6e7c4'; g.textAlign = 'center'; g.textBaseline = 'middle';
        g.font = '600 46px Poppins, sans-serif';
        g.fillText('UNIVERSITAS ' + String(KAMPUS || '').toUpperCase(), w / 2, h * 0.3);
        g.font = '600 120px "Noto Serif", Georgia, serif';
        let judul = String(NAMA_ACARA || 'Wisuda');
        while (g.measureText(judul).width > w - 160) g.font = g.font.replace(/\d+px/, (n) => parseInt(n, 10) - 6 + 'px');
        g.fillText(judul, w / 2, h * 0.58);
        g.fillStyle = 'rgba(232,196,110,.9)'; g.fillRect(w / 2 - 160, h * 0.78, 320, 5);
    });
    const tinggiBd = 5.2, lebarBd = (P.y2 - P.y1 + 20) * S;
    const backdrop = new T.Mesh(new T.BoxGeometry(0.3, tinggiBd, lebarBd),
        [new T.MeshStandardMaterial({ map: tBackdrop, roughness: 0.8, emissive: '#2a0507', emissiveIntensity: 0.25 }), M.hitam, M.hitam, M.hitam, M.hitam, M.hitam]);
    backdrop.position.set(wx(P.x1 - 4), TP + tinggiBd / 2, wz((P.y1 + P.y2) / 2));
    pasang(backdrop);
    // Lampu sorot hangat ke panggung.
    for (const yy of [P.y1 + 70, P.y2 - 70]) {
        const sorot = new T.SpotLight('#ffd9a0', 0.9, 40, 0.55, 0.6, 1.2);
        sorot.position.set(wx(P.x2 + 120), 14, wz(yy));
        sorot.target.position.set(wx((P.x1 + P.x2) / 2), TP, wz(yy));
        scene.add(sorot, sorot.target);
    }

    // Kursi senat: sandaran tinggi menghadap hadirin (+x).
    const gSenat = gabung([
        new T.BoxGeometry(0.55, 0.1, 0.55).translate(0, 0.48, 0),
        new T.BoxGeometry(0.1, 0.85, 0.55).translate(-0.24, 0.95, 0),
        new T.BoxGeometry(0.5, 0.45, 0.06).translate(0, 0.23, 0.22),
        new T.BoxGeometry(0.5, 0.45, 0.06).translate(0, 0.23, -0.22),
    ]);
    const senat = [];
    for (const [x, y0, n, jarak] of P.senat) for (let i = 0; i < n; i++) senat.push([x, y0 + i * jarak]);
    const mSenat = pasang(new T.InstancedMesh(gSenat, M.maroon, senat.length));
    const bantu = new T.Object3D();
    senat.forEach(([x, y], i) => { bantu.position.set(wx(x), TP, wz(y)); bantu.rotation.set(0, 0, 0); bantu.updateMatrix(); mSenat.setMatrixAt(i, bantu.matrix); });
    // Podium.
    const podium = new T.Group();
    podium.add(new T.Mesh(new T.BoxGeometry(0.7, 1.15, 0.9).translate(0, 0.575, 0), M.kayu));
    podium.add(new T.Mesh(new T.BoxGeometry(0.75, 0.06, 0.95).translate(0, 1.18, 0).rotateZ(-0.18), M.kayuGelap));
    podium.add(new T.Mesh(new T.CylinderGeometry(0.17, 0.17, 0.02, 32).rotateZ(Math.PI / 2).translate(0.36, 0.72, 0), M.emas));
    podium.children.forEach((c) => { c.castShadow = true; });
    podium.position.set(wx(P.podium[0]), TP, wz(P.podium[1]));
    scene.add(podium);

    // ---------- Objek ruangan ----------
    const LED = new T.MeshStandardMaterial({ color: '#0e1a2b', emissive: '#3aa6d8', emissiveIntensity: 0.35, roughness: 0.3 });
    const tTv = kanvasTeks(512, 288, (g, w, h) => {
        const gr = g.createLinearGradient(0, 0, w, h);
        gr.addColorStop(0, '#2b0b0d'); gr.addColorStop(1, '#932429');
        g.fillStyle = gr; g.fillRect(0, 0, w, h);
        g.fillStyle = '#f6e7c4'; g.textAlign = 'center'; g.textBaseline = 'middle';
        g.font = '600 34px "Noto Serif", Georgia, serif';
        g.fillText(String(NAMA_ACARA || 'Wisuda').slice(0, 30), w / 2, h / 2);
    });
    const layarTv = new T.MeshStandardMaterial({ map: tTv, emissive: '#ffffff', emissiveMap: tTv, emissiveIntensity: 0.55, roughness: 0.3 });

    function grup(x, y, putar = 0) {
        const g = new T.Group();
        g.position.set(wx(x), 0, wz(y));
        g.rotation.y = putar;
        scene.add(g);
        return g;
    }
    function ke(g, geo, mat) {
        const m = new T.Mesh(geo, mat);
        m.castShadow = true; m.receiveShadow = true;
        g.add(m);
        return m;
    }

    for (const o of D.objek) {
        if (o.t === 'padus') {
            const g = grup(o.x, o.y, o.putar);
            const p = o.p * S, l = o.l * S;
            for (let i = 0; i < 3; i++) ke(g, new T.BoxGeometry(p, 0.3 * (i + 1), l / 3).translate(0, 0.15 * (i + 1), -l / 2 + l / 6 + i * l / 3), M.kayuGelap);
            ke(g, new T.BoxGeometry(p * 1.05, 2.6, 0.18).translate(0, 2.2, -l / 2 - 0.4), LED);
            ke(g, new T.BoxGeometry(0.12, 1.3, 0.12).translate(-p / 2.2, 0.65, -l / 2 - 0.4), M.logam);
            ke(g, new T.BoxGeometry(0.12, 1.3, 0.12).translate(p / 2.2, 0.65, -l / 2 - 0.4), M.logam);
        } else if (o.t === 'band') {
            balok(o.x1, o.y1, o.x2, o.y2, 0.45, M.kayuGelap);
            const g = grup((o.x1 + o.x2) / 2, (o.y1 + o.y2) / 2);
            const y0 = 0.45;
            ke(g, new T.CylinderGeometry(0.35, 0.35, 0.4, 24).rotateX(Math.PI / 2).translate(-0.6, y0 + 0.36, -0.6), bahan('#7a1d22', { roughness: 0.4 }));
            for (const [dx, dz] of [[-0.1, -1.0], [-0.1, -0.2], [-1.1, -0.9]]) ke(g, new T.CylinderGeometry(0.18, 0.18, 0.22, 20).translate(dx, y0 + 0.65, dz), bahan('#8a2a2f', { roughness: 0.4 }));
            for (const [dx, dz] of [[-1.3, -0.1], [0.3, -1.4]]) {
                ke(g, new T.CylinderGeometry(0.02, 0.02, 1.1, 8).translate(dx, y0 + 0.55, dz), M.logam);
                ke(g, new T.CylinderGeometry(0.32, 0.32, 0.015, 24).translate(dx, y0 + 1.1, dz), M.emas);
            }
            ke(g, new T.BoxGeometry(0.4, 0.1, 1.3).translate(1.0, y0 + 0.85, 0.7), M.hitam);
            ke(g, new T.BoxGeometry(0.06, 0.8, 0.06).translate(1.0, y0 + 0.4, 0.2), M.logam);
            ke(g, new T.BoxGeometry(0.06, 0.8, 0.06).translate(1.0, y0 + 0.4, 1.2), M.logam);
            for (const dz of [-2.4, 2.4]) ke(g, new T.BoxGeometry(0.6, 1.0, 0.6).translate(1.8, y0 + 0.5, dz), M.hitam);
        } else if (o.t === 'sofa') {
            const gSofa = gabung([
                new T.BoxGeometry(0.85, 0.42, 0.8).translate(0, 0.21, 0),
                new T.BoxGeometry(0.2, 0.55, 0.8).translate(0.33, 0.6, 0),
                new T.BoxGeometry(0.75, 0.2, 0.14).translate(0, 0.52, 0.34),
                new T.BoxGeometry(0.75, 0.2, 0.14).translate(0, 0.52, -0.34),
            ]);
            const ys = [];
            for (let y = o.y[0]; y <= o.y[1]; y += o.jarak) ys.push(y);
            const m = pasang(new T.InstancedMesh(gSofa, bahan('#26262a', { roughness: 0.35 }), ys.length));
            ys.forEach((y, i) => { bantu.position.set(wx(o.x), 0, wz(y + 9)); bantu.updateMatrix(); m.setMatrixAt(i, bantu.matrix); });
        } else if (o.t === 'meja') {
            for (const y of o.y) {
                const g = grup(o.x, y + 13);
                ke(g, new T.BoxGeometry(0.6, 0.06, 1.3).translate(0, 0.74, 0), M.kain);
                ke(g, new T.BoxGeometry(0.56, 0.7, 1.26).translate(0, 0.37, 0), M.kain);
            }
        } else if (o.t === 'meja-ijazah') {
            const g = grup((o.x1 + o.x2) / 2, (o.y1 + o.y2) / 2);
            const p = (o.x2 - o.x1) * S;
            ke(g, new T.BoxGeometry(p, 0.06, 0.8).translate(0, 0.76, 0), M.kain);
            ke(g, new T.BoxGeometry(p - 0.05, 0.72, 0.76).translate(0, 0.37, 0), M.merah);
            for (let i = 0; i < 9; i++) ke(g, new T.BoxGeometry(0.32, 0.04 + (i % 3) * 0.05, 0.24).translate(-p / 2 + 0.4 + i * (p - 0.8) / 8, 0.82, 0), M.maroon);
        } else if (o.t === 'barisan') {
            const tB = kanvasTeks(2048, 128, (g, w, h) => {
                g.fillStyle = '#c62828'; g.fillRect(0, 0, w, h);
                g.fillStyle = '#e9c46a'; g.fillRect(0, 8, w, 6); g.fillRect(0, h - 14, w, 6);
                g.fillStyle = '#fff'; g.textAlign = 'center'; g.textBaseline = 'middle';
                g.font = '600 54px Poppins, sans-serif';
                g.fillText(o.teks || '', w / 2, h / 2 + 2);
            });
            const m = new T.Mesh(new T.BoxGeometry((o.x2 - o.x1) * S, 0.04, (o.y2 - o.y1) * S),
                [M.merah, M.merah, new T.MeshStandardMaterial({ map: tB, roughness: 0.95 }), M.merah, M.merah, M.merah]);
            m.position.set(wx((o.x1 + o.x2) / 2), 0.02, wz((o.y1 + o.y2) / 2));
            pasang(m, false);
        } else if (o.t === 'partisi') {
            balok(o.x1, o.y1, o.x2, o.y2, 2.4, M.partisi);
            balok(o.x1, o.y1, o.x2, o.y2, 0.08, M.kayu, 2.4);
        } else if (o.t === 'tv') {
            const g = grup(o.x, o.y, o.putar || 0);
            ke(g, new T.CylinderGeometry(0.05, 0.05, 2.2, 12).translate(0, 1.1, 0), M.logam);
            ke(g, new T.BoxGeometry(0.7, 0.05, 0.7).translate(0, 0.025, 0), M.hitam);
            ke(g, new T.BoxGeometry(0.1, 1.55, 2.7).translate(0, 2.55, 0), M.hitam);
            ke(g, new T.PlaneGeometry(2.55, 1.42).rotateY(Math.PI / 2).translate(0.056, 2.55, 0), layarTv);
        }
    }

    // ---------- Kursi orang tua (instanced) ----------
    const gKursiTamu = gabung([
        new T.BoxGeometry(0.46, 0.07, 0.46).translate(0, 0.45, 0),
        new T.BoxGeometry(0.07, 0.48, 0.46).translate(0.2, 0.72, 0),
        new T.BoxGeometry(0.42, 0.42, 0.04).translate(0, 0.21, 0.2),
        new T.BoxGeometry(0.42, 0.42, 0.04).translate(0, 0.21, -0.2),
    ]);
    const tamu = [];
    for (const [y1, y2, xAkhir] of D.ortu) for (let x = 921; x <= xAkhir; x += 26.1) for (let y = y1; y <= y2; y += 11.4) tamu.push([x, y]);
    const mTamu = pasang(new T.InstancedMesh(gKursiTamu, bahan('#e08a8c', { roughness: 0.8 }), tamu.length));
    tamu.forEach(([x, y], i) => { bantu.position.set(wx(x), 0, wz(y)); bantu.updateMatrix(); mTamu.setMatrixAt(i, bantu.matrix); });

    // ---------- Kursi wisudawan (instanced, warna per prodi) ----------
    const PRODI = D.prodi;
    const awalan = (k) => (String(k).match(/^[A-Z]+/) || [''])[0];
    const infoProdi = (k) => PRODI.find((p) => p[0] === awalan(k));
    const kursi = D.kursi.map(([k, x, y]) => ({ k: String(k || ''), x, y }));
    const gKursi = gabung([
        new T.BoxGeometry(0.5, 0.08, 0.5).translate(0, 0.45, 0),
        new T.BoxGeometry(0.07, 0.52, 0.5).translate(0.22, 0.74, 0),
        new T.BoxGeometry(0.04, 0.42, 0.04).translate(-0.21, 0.2, 0.21),
        new T.BoxGeometry(0.04, 0.42, 0.04).translate(-0.21, 0.2, -0.21),
        new T.BoxGeometry(0.04, 0.42, 0.04).translate(0.21, 0.2, 0.21),
        new T.BoxGeometry(0.04, 0.42, 0.04).translate(0.21, 0.2, -0.21),
    ]);
    const mKursi = pasang(new T.InstancedMesh(gKursi, bahan('#ffffff', { roughness: 0.55 }), kursi.length));
    const warnaAsli = kursi.map((s) => new T.Color(s.k ? (infoProdi(s.k) || [0, 0, '#a7a7a7'])[2] : '#bdbdbd'));
    kursi.forEach((s, i) => {
        bantu.position.set(wx(s.x), 0, wz(s.y)); bantu.updateMatrix();
        mKursi.setMatrixAt(i, bantu.matrix); mKursi.setColorAt(i, warnaAsli[i]);
    });

    // Kode kursi di atas dudukan, satu tekstur per wilayah.
    function labelWilayah(daftar) {
        if (!daftar.length) return;
        const xs = daftar.map((s) => s.x), ys = daftar.map((s) => s.y);
        const x1 = Math.min(...xs) - 8, x2 = Math.max(...xs) + 8, y1 = Math.min(...ys) - 8, y2 = Math.max(...ys) + 8;
        const k = HP ? 7 : 10;
        const t = kanvasTeks(Math.round((x2 - x1) * k), Math.round((y2 - y1) * k), (g) => {
            g.textAlign = 'center'; g.textBaseline = 'middle';
            for (const s of daftar) {
                if (!s.k) continue;
                const terang = ['#f2d600', '#17a34a', '#ec7a30'].includes((infoProdi(s.k) || [])[2]);
                g.font = `700 ${(s.k.length > 4 ? 2.35 : 2.8) * k}px Poppins, sans-serif`;
                g.fillStyle = terang ? '#1f1a17' : '#ffffff';
                g.fillText(s.k, (s.x - x1 - 1.6) * k, (s.y - y1) * k);
            }
        });
        const bidang = new T.Mesh(new T.PlaneGeometry((x2 - x1) * S, (y2 - y1) * S), new T.MeshBasicMaterial({ map: t, transparent: true, depthWrite: false, toneMapped: false }));
        bidang.rotation.x = -Math.PI / 2;
        bidang.position.set(wx((x1 + x2) / 2), 0.493, wz((y1 + y2) / 2));
        bidang.renderOrder = 2;
        scene.add(bidang);
    }
    const siapFont = document.fonts && document.fonts.load ? document.fonts.load('700 30px Poppins') : Promise.resolve();
    siapFont.catch(() => {}).then(() => {
        labelWilayah(kursi.filter((s) => s.y < 528 && s.x < 940));
        labelWilayah(kursi.filter((s) => s.y >= 528 && s.x < 940));
    });

    // ---------- Panah alur bergerak ----------
    const panahGeo = (() => {
        const sh = new T.Shape();
        sh.moveTo(0.32, 0); sh.lineTo(-0.06, 0.3); sh.lineTo(-0.22, 0.3); sh.lineTo(0.14, 0);
        sh.lineTo(-0.22, -0.3); sh.lineTo(-0.06, -0.3); sh.closePath();
        return new T.ShapeGeometry(sh).scale(1.5, 1.5, 1).rotateX(-Math.PI / 2);
    })();
    const JARAK_PANAH = 1.6, LAJU = 1.5;
    const grupAlur = new T.Group();
    scene.add(grupAlur);
    const alur = (D.alur || []).map((a) => {
        const titik3 = a.titik.map(([x, y, h]) => new T.Vector3(wx(x), (h ? TP : 0) + 0.07, wz(y)));
        const panjang = [0];
        for (let i = 1; i < titik3.length; i++) panjang.push(panjang[i - 1] + titik3[i].distanceTo(titik3[i - 1]));
        const total = panjang[panjang.length - 1];
        const n = Math.max(2, Math.floor(total / JARAK_PANAH));
        const warna = a.jenis === 'naik' ? '#1fb85a' : '#e0352f';
        const mesh = new T.InstancedMesh(panahGeo, new T.MeshBasicMaterial({ color: warna, transparent: true, opacity: 0.95, depthWrite: false, toneMapped: false, side: T.DoubleSide }), n);
        mesh.renderOrder = 3;
        mesh.frustumCulled = false;
        grupAlur.add(mesh);
        return { titik3, panjang, total, n, mesh };
    });
    const posAlur = new T.Vector3();
    function gerakAlur(detik) {
        for (const a of alur) {
            for (let i = 0; i < a.n; i++) {
                const d = (i * (a.total / a.n) + detik * LAJU) % a.total;
                let k = 1;
                while (k < a.panjang.length - 1 && a.panjang[k] < d) k++;
                const p0 = a.titik3[k - 1], p1 = a.titik3[k];
                const seg = a.panjang[k] - a.panjang[k - 1] || 1;
                posAlur.lerpVectors(p0, p1, (d - a.panjang[k - 1]) / seg);
                const ujung = Math.min(d, a.total - d);
                const skala = Math.min(1, ujung / 0.8 + 0.15);
                bantu.position.copy(posAlur);
                bantu.rotation.set(0, Math.atan2(-(p1.z - p0.z), p1.x - p0.x), 0);
                bantu.scale.setScalar(skala);
                bantu.updateMatrix();
                a.mesh.setMatrixAt(i, bantu.matrix);
            }
            a.mesh.instanceMatrix.needsUpdate = true;
        }
        bantu.scale.setScalar(1);
    }
    gerakAlur(0);
    const tombolAlur = document.getElementById('d3-alur');
    if (tombolAlur) tombolAlur.addEventListener('click', () => {
        grupAlur.visible = !grupAlur.visible;
        tombolAlur.setAttribute('aria-pressed', String(grupAlur.visible));
    });

    // ---------- Label zona (HTML) ----------
    const lapisLabel = document.getElementById('d3-label');
    const labelZona = (D.label || []).map(([teks, x, y, h]) => {
        const el = document.createElement('div');
        el.className = 'd3-lbl';
        el.textContent = teks;
        el.style.left = '0';
        el.style.top = '0';
        lapisLabel.appendChild(el);
        return { el, pos: new T.Vector3(wx(x), h, wz(y)) };
    });
    const v = new T.Vector3();
    function posisiLabel(w, h) {
        for (const l of labelZona) {
            v.copy(l.pos).project(camera);
            const tampak = v.z < 1 && Math.abs(v.x) < 1.05 && Math.abs(v.y) < 1.05 && camera.position.distanceTo(l.pos) < 95;
            l.el.style.display = tampak ? '' : 'none';
            if (tampak) l.el.style.transform = `translate(${((v.x + 1) / 2) * w}px, ${((1 - v.y) / 2) * h}px) translate(-50%, -50%)`;
        }
    }

    // ---------- Legenda ----------
    document.getElementById('d3-lg').innerHTML = '';
    for (const [kode, nama, warna] of PRODI) {
        const li = document.createElement('li');
        const sw = document.createElement('span');
        sw.className = 'd3-sw'; sw.style.background = warna;
        const tx = document.createElement('span');
        const b = document.createElement('b'); b.textContent = kode;
        tx.append(b, ' ' + nama);
        li.append(sw, tx);
        document.getElementById('d3-lg').appendChild(li);
    }

    // ---------- Kamera & tampilan ----------
    const tengah = [wx(880), 0, wz(540)];
    const TAMPILAN = {
        awal: HP ? [[wx(150), 62, wz(1350)], [wx(800), 0, wz(540)]] : [[wx(-120), 54, wz(1380)], [wx(720), 0, wz(560)]],
        atas: [[wx(830), HP ? 120 : 80, wz(548)], [wx(830), 0, wz(540)]],
        panggung: [[wx(250), TP + 2.2, wz(540)], [wx(900), 0, wz(540)]],
        tamu: [[wx(1600), 9, wz(540)], [wx(500), 1, wz(540)]],
    };
    let animasi = null;
    function terbang(pos, target, ms = 1200) {
        animasi = { mulai: performance.now(), ms: KURANGI ? 1 : ms, p0: camera.position.clone(), t0: controls.target.clone(), p1: new T.Vector3(...pos), t1: new T.Vector3(...target) };
    }
    camera.position.set(wx(900), 150, wz(560) + 40);
    controls.target.set(...tengah);
    terbang(...TAMPILAN.awal, 2400);

    const tombolPutar = document.getElementById('d3-putar');
    document.querySelectorAll('[data-v]').forEach((b) => b.addEventListener('click', () => terbang(...TAMPILAN[b.dataset.v])));
    tombolPutar.addEventListener('click', () => {
        controls.autoRotate = !controls.autoRotate;
        controls.autoRotateSpeed = 0.5;
        tombolPutar.setAttribute('aria-pressed', String(controls.autoRotate));
        tombolPutar.textContent = controls.autoRotate ? 'Berhenti' : 'Putar';
    });

    // ---------- Cari & sorot kursi ----------
    const hasil = document.getElementById('d3-hasil');
    const input = document.getElementById('d3-q');
    const pudar = new T.Color('#d9d2c6');
    const penanda = [];
    const pin = new T.Group();
    pin.add(new T.Mesh(new T.ConeGeometry(0.28, 0.75, 24).rotateX(Math.PI), bahan('#b43237', { emissive: '#b43237', emissiveIntensity: 0.45 })));
    pin.add(new T.Mesh(new T.SphereGeometry(0.3, 24, 16).translate(0, 0.45, 0), bahan('#b43237', { emissive: '#b43237', emissiveIntensity: 0.45 })));
    const cincinGeo = new T.RingGeometry(0.45, 0.6, 40).rotateX(-Math.PI / 2);

    function tulis(...bagian) {
        hasil.textContent = '';
        for (const b of bagian) {
            if (b && b.tebal) { const el = document.createElement('b'); el.textContent = b.tebal; hasil.appendChild(el); } else hasil.append(String(b));
        }
    }
    function sorot(kodeMasuk, terbangKe = true, siapa = '') {
        const kode = String(kodeMasuk || '').toUpperCase().replace(/\s+/g, '');
        penanda.splice(0).forEach((p) => scene.remove(p));
        kursi.forEach((s, i) => mKursi.setColorAt(i, warnaAsli[i]));
        mKursi.instanceColor.needsUpdate = true;
        if (!kode) { tulis('Ketik NPM wisudawan, atau kode kursi dari undangan digital.'); return; }
        const idx = [];
        kursi.forEach((s, i) => { if (s.k.toUpperCase() === kode) idx.push(i); });
        if (!idx.length) {
            tulis(siapa, 'Kursi ', { tebal: kode }, infoProdi(kode) ? ' belum tercantum di denah. Silakan tanyakan panitia di lokasi.' : ' tidak ditemukan. Periksa lagi kode di undangan.');
            return;
        }
        kursi.forEach((s, i) => { if (!idx.includes(i)) mKursi.setColorAt(i, warnaAsli[i].clone().lerp(pudar, 0.65)); });
        idx.forEach((i) => {
            mKursi.setColorAt(i, new T.Color('#b43237'));
            const p = pin.clone();
            p.position.set(wx(kursi[i].x), 2.3, wz(kursi[i].y));
            const c = new T.Mesh(cincinGeo, new T.MeshBasicMaterial({ color: '#b43237', transparent: true, opacity: 0.8, depthWrite: false }));
            c.position.set(wx(kursi[i].x), 0.03, wz(kursi[i].y));
            scene.add(p, c);
            penanda.push(p, c);
        });
        mKursi.instanceColor.needsUpdate = true;
        const info = infoProdi(kode);
        tulis(siapa, 'Kursi ', { tebal: kode }, info && !siapa ? ' · ' + info[1] : '', idx.length > 1 ? ' · tertulis ' + idx.length + '× di denah' : '');
        if (terbangKe) {
            const s = kursi[idx[0]];
            terbang([wx(s.x) + (HP ? 10 : 8), HP ? 15 : 10, wz(s.y) + (HP ? 12 : 9)], [wx(s.x), 0.4, wz(s.y)]);
        }
        try { history.replaceState(null, '', '#' + kode); } catch (e) { /* abaikan */ }
    }
    let permintaan = 0;
    async function cariNpm(npm) {
        const nomor = ++permintaan;
        tulis('Mencari NPM ', { tebal: npm }, '…');
        try {
            const r = await fetch(URL_CARI + '?npm=' + encodeURIComponent(npm), { headers: { Accept: 'application/json' } });
            if (nomor !== permintaan) return;
            if (r.status === 429) { tulis('Terlalu banyak pencarian. Coba lagi sebentar lagi.'); return; }
            const j = await r.json();
            if (!j.ditemukan) { sorot(''); tulis(j.pesan || 'NPM tidak ditemukan.'); return; }
            const siapa = j.nama + ' (' + j.npm + ') · ' + j.prodi + ' · ';
            if (!j.kode) { sorot(''); tulis(siapa, 'Nomor kursi belum ditentukan panitia.'); return; }
            input.value = j.kode;
            sorot(j.kode, true, siapa);
        } catch (e) {
            if (nomor === permintaan) tulis('Pencarian gagal. Periksa koneksi lalu coba lagi.');
        }
    }
    document.getElementById('d3-form').addEventListener('submit', (e) => {
        e.preventDefault();
        input.blur();
        const nilai = input.value.trim();
        const angka = nilai.replace(/\D/g, '');
        if (URL_CARI && /^[\d\s.-]+$/.test(nilai) && angka.length >= 6) cariNpm(angka);
        else sorot(nilai);
    });
    function dariHash() {
        const h = decodeURIComponent(location.hash.slice(1));
        if (/^[A-Za-z]{1,4}\d{1,3}$/.test(h)) { input.value = h.toUpperCase(); sorot(h); return true; }
        if (Object.prototype.hasOwnProperty.call(TAMPILAN, h)) { terbang(...TAMPILAN[h]); return true; }
        return false;
    }
    window.addEventListener('hashchange', dariHash);

    // ---------- Arahkan / ketuk kursi ----------
    const ray = new T.Raycaster();
    const titik = new T.Vector2();
    const tip = document.getElementById('d3-tip');
    function kursiDi(e) {
        const r = kanvas.getBoundingClientRect();
        titik.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
        ray.setFromCamera(titik, camera);
        const kena = ray.intersectObject(mKursi)[0];
        return kena ? { s: kursi[kena.instanceId], x: e.clientX - r.left, y: e.clientY - r.top } : null;
    }
    kanvas.addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') return;
        const h = kursiDi(e);
        if (h && h.s.k) {
            const info = infoProdi(h.s.k);
            tip.textContent = h.s.k + (info ? ' · ' + info[1] : '');
            tip.style.left = h.x + 'px'; tip.style.top = h.y + 'px';
            tip.hidden = false; kanvas.style.cursor = 'pointer';
        } else { tip.hidden = true; kanvas.style.cursor = ''; }
    });
    kanvas.addEventListener('pointerleave', () => { tip.hidden = true; });
    let tekan = null;
    kanvas.addEventListener('pointerdown', (e) => { tekan = [e.clientX, e.clientY]; });
    kanvas.addEventListener('pointerup', (e) => {
        if (!tekan || Math.hypot(e.clientX - tekan[0], e.clientY - tekan[1]) > 6) return;
        const h = kursiDi(e);
        if (h && h.s.k) { input.value = h.s.k; sorot(h.s.k, false); }
    });

    // ---------- Ukuran & loop ----------
    let W = 1, H = 1;
    function ukur() {
        W = wadah.clientWidth; H = wadah.clientHeight;
        renderer.setSize(W, H, false);
        camera.aspect = W / H;
        camera.updateProjectionMatrix();
    }
    new ResizeObserver(ukur).observe(wadah);
    ukur();
    const adaHash = dariHash();

    const halus = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
    let pertama = true;
    renderer.setAnimationLoop((now) => {
        if (animasi) {
            const t = Math.min(1, (now - animasi.mulai) / animasi.ms);
            const e = halus(t);
            camera.position.lerpVectors(animasi.p0, animasi.p1, e);
            controls.target.lerpVectors(animasi.t0, animasi.t1, e);
            if (t >= 1) animasi = null;
        }
        if (!KURANGI && grupAlur.visible) gerakAlur(now / 1000);
        if (!KURANGI) {
            for (const p of penanda) {
                if (p.isGroup) p.position.y = 2.3 + Math.sin(now / 260) * 0.3;
                else { const f = (now / 1400) % 1; p.scale.setScalar(1 + f * 1.6); p.material.opacity = 0.85 * (1 - f); }
            }
        }
        controls.update();
        renderer.render(scene, camera);
        posisiLabel(W, H);
        if (pertama) {
            pertama = false;
            const muat = document.getElementById('d3-muat');
            muat.classList.add('selesai');
            setTimeout(() => muat.remove(), 700);
            if (adaHash) animasi && (animasi.ms = Math.max(animasi.ms, 1600));
        }
    });
})();
