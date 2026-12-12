{{-- Gaya bersama undangan tamu dan undangan wisudawan (halaman web). --}}
<style>
        :root {
            --merah: #B43237;
            --merah-tua: #932429;
            --tinta: #1f1a17;
            --redup: #6b635a;
            --garis: #e4dfd6;
            --kertas: #f4f1ea;
            --emas: #b8923a;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Poppins', system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: var(--kertas);
            color: var(--tinta);
            font-size: 15px;
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }
        .serif { font-family: 'Noto Serif', Georgia, 'Times New Roman', serif; }

        .lembar {
            max-width: 720px;
            margin: 32px auto 0;
            background: #fff;
            border: 1px solid var(--garis);
        }

        /* Kop: logo dipotong tepat pada isinya (file logo punya tepi kosong yang lebar). */
        .kop { background: var(--merah); padding: 26px 24px; }
        .kop .logo {
            width: min(330px, 82%);
            aspect-ratio: 1748 / 452;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
        }
        .kop .logo img {
            position: absolute;
            width: 124.26%;
            max-width: none;
            left: -11.61%;
            top: -29.42%;
        }

        .judul { text-align: center; padding: 36px 32px 0; }
        .judul .label {
            font-size: 12px;
            font-weight: 500;
            letter-spacing: .32em;
            text-transform: uppercase;
            color: var(--merah);
        }
        .judul h1 { font-size: 30px; font-weight: 600; line-height: 1.25; margin-top: 12px; text-wrap: balance; }
        .judul .tanggal { color: var(--redup); margin-top: 8px; }
        .judul::after {
            content: "";
            display: block;
            width: 56px;
            height: 2px;
            background: var(--emas);
            margin: 26px auto 0;
        }

        .isi { padding: 30px 56px 44px; }

        .yth { color: var(--redup); font-size: 14px; }
        .nama { font-size: 24px; font-weight: 600; line-height: 1.3; margin-top: 2px; text-wrap: balance; }
        .jabatan, .nama + .instansi { margin-top: 6px; }
        .instansi { color: var(--redup); }

        /* Undangan wisudawan: foto di samping nama. */
        .penerima { display: flex; align-items: flex-start; gap: 20px; }
        /* Bingkai foto: garis emas tipis, tepi putih, bayangan halus. */
        .penerima .foto {
            width: 106px; height: 130px; object-fit: cover; flex: none;
            padding: 5px; background: #fff;
            border: 1px solid var(--emas); border-radius: 3px;
            box-shadow: 0 3px 10px -2px rgba(31, 26, 23, .22);
        }

        .pengantar { margin-top: 24px; }
        .pengantar-isi { margin-top: 12px; }
        .pengantar-isi strong { font-weight: 600; }

        .rincian { margin-top: 26px; border-top: 1px solid var(--garis); }
        .rincian div {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 16px;
            padding: 12px 0;
            border-bottom: 1px solid var(--garis);
        }
        .rincian dt { color: var(--redup); font-size: 14px; }
        .rincian dd { font-weight: 500; }
        .rincian dd small { display: block; font-weight: 400; font-size: 14px; color: var(--redup); }
        .rincian a { color: var(--merah); font-weight: 400; font-size: 14px; text-underline-offset: 3px; }

        /* Blok QR kehadiran: desain kartu merah muda (permintaan pimpinan, tetap seperti desain awal). */
        .kehadiran { margin-top: 32px; }
        .kehadiran h2 { display: flex; align-items: center; gap: 12px; font-size: 20px; font-weight: 600; color: var(--merah); }
        .kehadiran .ikon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 48px; height: 48px; border-radius: 50%; flex: none;
            background: rgba(180, 50, 55, .1); color: var(--merah);
        }
        .kehadiran .petunjuk { color: var(--redup); font-size: 14px; margin-top: 8px; }
        .kehadiran .kotak {
            width: fit-content; max-width: 100%; margin: 20px auto 0; padding: 14px;
            background: linear-gradient(135deg, #fef2f2, #fee2e2);
            border-radius: 12px; text-align: center;
        }
        .kehadiran .kode {
            display: block; background: #fff; border-radius: 8px; padding: 16px; line-height: 0;
            box-shadow: 0 4px 10px -4px rgba(0, 0, 0, .12);
            margin-bottom: 12px;
        }
        .kehadiran .kode img { width: 192px; max-width: 100%; height: auto; aspect-ratio: 1; }
        .kehadiran .label { background: var(--merah); color: #fff; border-radius: 8px; padding: 12px 16px; }
        .kehadiran .label strong { display: block; font-weight: 600; }
        .kehadiran .label span { display: block; font-size: 12px; color: #fee2e2; }
        .kehadiran .tercatat { color: #15803d; font-weight: 500; font-size: 14px; margin-top: 16px; }

        /* Varian dua sisi (undangan wisudawan): teks dan tombol unduh di kiri, kartu QR di kanan. */
        .kehadiran.dua-sisi { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 28px; align-items: center; }
        .kehadiran.dua-sisi .kotak { margin: 0; }
        .kehadiran.dua-sisi .kode { margin-bottom: 0; }
        .kehadiran .tombol.unduh { display: inline-flex; align-items: center; gap: 8px; margin-top: 18px; }

        .peta { margin-top: 26px; }
        .peta p { font-size: 14px; color: var(--redup); margin-bottom: 8px; }
        .peta iframe { display: block; width: 100%; height: 300px; border: 1px solid var(--garis); }

        .aksi { margin-top: 30px; }
        .tombol {
            display: inline-block;
            background: var(--merah);
            color: #fff;
            text-decoration: none;
            font-size: 14.5px;
            font-weight: 500;
            padding: 11px 22px;
            border-radius: 4px;
        }
        .tombol:hover, .tombol:focus-visible { background: var(--merah-tua); }
        .tombol:focus-visible, .rincian a:focus-visible { outline: 2px solid var(--tinta); outline-offset: 2px; }

        .catatan {
            margin-top: 30px;
            padding-top: 18px;
            border-top: 1px solid var(--garis);
            font-size: 13.5px;
            color: var(--redup);
        }
        .catatan p { color: var(--tinta); font-weight: 500; margin-bottom: 4px; }
        .catatan ul { padding-left: 18px; }

        .kaki { text-align: center; color: var(--redup); font-size: 12.5px; padding: 20px 16px 32px; }

        @media (max-width: 600px) {
            .lembar { margin: 12px 12px 0; }
            .kop { padding: 22px 16px; }
            .judul { padding: 28px 20px 0; }
            .judul h1 { font-size: 25px; }
            .isi { padding: 26px 22px 34px; }
            .nama { font-size: 21px; }
            .rincian div { grid-template-columns: 104px 1fr; gap: 12px; }
            .kehadiran h2 { font-size: 18px; }
            .kehadiran .kode img { width: 208px; }
            .kehadiran.dua-sisi { grid-template-columns: minmax(0, 1fr); gap: 0; }
            /* Di HP kartu QR selebar tombol unduh supaya mudah dipindai panitia. */
            .kehadiran.dua-sisi .kotak { width: 100%; margin: 20px 0 0; padding: 10px; }
            .kehadiran.dua-sisi .kode { padding: 12px; }
            .kehadiran.dua-sisi .kode img { width: 100%; }
            .kehadiran .tombol.unduh { display: flex; justify-content: center; }
            .penerima .foto { width: 90px; height: 110px; padding: 4px; }
            .tombol { display: block; text-align: center; padding: 13px 22px; }
        }
</style>
