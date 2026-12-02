<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Undangan {{ $event->name }} - {{ $tamu->nama }}</title>

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

    <meta property="og:type" content="website">
    <meta property="og:title" content="Undangan {{ $event->name }}">
    <meta property="og:description" content="Undangan resmi untuk {{ $tamu->nama }}">
    <meta property="og:url" content="{{ request()->url() }}">
    @if($event->feature_image)
    <meta property="og:image" content="{{ asset('storage/' . $event->feature_image) }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:wght@500;600&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

    {{-- Halaman ini sengaja memakai CSS sendiri (bukan Tailwind) supaya tampil sama di mana pun dibuka. --}}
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
            max-width: 384px; margin: 24px auto 0; padding: 32px;
            background: linear-gradient(135deg, #fef2f2, #fee2e2);
            border-radius: 12px; text-align: center;
        }
        .kehadiran .kode {
            display: inline-block; background: #fff; border-radius: 8px; padding: 24px; line-height: 0;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, .1), 0 4px 6px -4px rgba(0, 0, 0, .1);
            margin-bottom: 16px;
        }
        .kehadiran .kode img { width: 192px; height: 192px; }
        .kehadiran .label { background: var(--merah); color: #fff; border-radius: 8px; padding: 12px 16px; }
        .kehadiran .label strong { display: block; font-weight: 600; }
        .kehadiran .label span { display: block; font-size: 12px; color: #fee2e2; }
        .kehadiran .tercatat { color: #15803d; font-weight: 500; font-size: 14px; margin-top: 16px; }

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
            .kehadiran .kotak { padding: 24px 20px; }
            .kehadiran .kode { padding: 18px; }
            .kehadiran .kode img { width: 208px; height: 208px; }
            .tombol { display: block; text-align: center; padding: 13px 22px; }
        }
    </style>
</head>
<body>
    <main class="lembar">
        <div class="kop">
            <div class="logo">
                <img src="{{ asset('logo-ewisuda-putih.png') }}" alt="E-Wisuda Universitas Sangga Buana YPKP">
            </div>
        </div>

        <header class="judul">
            <p class="label">Undangan Resmi</p>
            <h1 class="serif">{{ $event->name }}</h1>
            <p class="tanggal">{{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>
        </header>

        <div class="isi">
            <p class="yth">Kepada Yth.</p>
            <p class="nama serif">{{ $tamu->nama }}</p>
            @if($tamu->jabatan)
                <p class="jabatan">{{ $tamu->jabatan }}</p>
            @endif
            @if($tamu->instansi)
                <p class="instansi">{{ $tamu->instansi }}</p>
            @endif

            <p class="pengantar">Dengan hormat,</p>
            <p class="pengantar-isi">
                Melalui surat ini Universitas Sangga Buana YPKP mengundang Bapak/Ibu untuk berkenan hadir pada
                <strong>{{ $event->name }}</strong>
                yang diselenggarakan pada waktu dan tempat sebagaimana tercantum di bawah ini.
                Kehadiran Bapak/Ibu merupakan kehormatan bagi kami.
            </p>

            <dl class="rincian">
                <div>
                    <dt>Hari, tanggal</dt>
                    <dd>{{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</dd>
                </div>
                <div>
                    <dt>Waktu</dt>
                    <dd>{{ \Carbon\Carbon::parse($event->time)->format('H.i') }} WIB</dd>
                </div>
                <div>
                    <dt>Tempat</dt>
                    <dd>
                        {{ $event->location_name }}
                        @if($event->location_address && $event->location_address !== $event->location_name)
                            <small>{{ $event->location_address }}</small>
                        @endif
                        @if($event->maps_url)
                            <a href="{{ $event->maps_url }}" target="_blank" rel="noopener noreferrer">Lihat peta lokasi</a>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Kategori</dt>
                    <dd>{{ $tamu->kategori_label }}</dd>
                </div>
                <div>
                    <dt>Nomor kursi</dt>
                    <dd>{{ $tamu->nomor_kursi ?? 'Diarahkan panitia' }}</dd>
                </div>
            </dl>

            <section class="kehadiran">
                <h2>
                    <span class="ikon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>
                            <path d="M14 14h3v3h-3zM20 14v.01M14 20v.01M17.5 20h3.5v-2.5" stroke-linecap="round"/>
                        </svg>
                    </span>
                    QR Code Kehadiran
                </h2>
                <p class="petunjuk">Tunjukkan QR Code ini kepada panitia di meja penerima tamu. QR berlaku untuk satu orang.</p>

                <div class="kotak">
                    <div class="kode">
                        <img src="{{ $qrCode }}" alt="QR Code kehadiran untuk {{ $tamu->nama }}">
                    </div>
                    <div class="label">
                        <strong>{{ $tamu->kategori_label }}</strong>
                        <span>Kehadiran</span>
                    </div>
                    @if($tamu->sudahHadir())
                        <p class="tercatat">Kehadiran tercatat pukul {{ $tamu->hadir_at->format('H.i') }} WIB</p>
                    @endif
                </div>
            </section>

            <div class="aksi">
                <a class="tombol" href="{{ route('tamu-invitation.download', ['token' => $tamu->token]) }}">Unduh undangan (PDF)</a>
            </div>

            <div class="catatan">
                <p>Catatan</p>
                <ul>
                    <li>Simpan halaman ini atau unduh PDF untuk ditunjukkan saat tiba di lokasi.</li>
                    <li>Undangan bersifat pribadi; mohon tidak diteruskan kepada pihak lain.</li>
                    <li>Mohon hadir sebelum acara dimulai.</li>
                </ul>
            </div>
        </div>
    </main>

    <p class="kaki">Universitas Sangga Buana YPKP &middot; E-Wisuda</p>
</body>
</html>
