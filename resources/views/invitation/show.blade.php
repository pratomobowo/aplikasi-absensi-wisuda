<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Undangan Wisuda - {{ $mahasiswa->nama }}</title>

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

    <meta property="og:type" content="website">
    <meta property="og:title" content="Undangan Wisuda - {{ $mahasiswa->nama }}">
    <meta property="og:description" content="Undangan {{ $event->name }} untuk {{ $mahasiswa->nama }} ({{ $mahasiswa->npm }})">
    <meta property="og:url" content="{{ request()->url() }}">
    @if($event->feature_image)
    <meta property="og:image" content="{{ asset('storage/' . $event->feature_image) }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="675">
    @endif

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Undangan Wisuda - {{ $mahasiswa->nama }}">
    <meta name="twitter:description" content="Undangan Wisuda {{ $event->name }} untuk {{ $mahasiswa->nama }} ({{ $mahasiswa->npm }})">
    @if($event->feature_image)
    <meta name="twitter:image" content="{{ asset('storage/' . $event->feature_image) }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:wght@500;600&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

    {{-- Halaman undangan memakai CSS sendiri (bukan Tailwind) supaya tampil sama di mana pun dibuka. --}}
    @include('invitation.partials.gaya-undangan')
</head>
<body>
    <main class="lembar">
        <div class="kop">
            <div class="logo">
                <img src="{{ asset('logo-ewisuda-putih.png') }}" alt="E-Wisuda Universitas Sangga Buana YPKP">
            </div>
        </div>

        <header class="judul">
            <p class="label">Undangan Wisuda</p>
            <h1 class="serif">{{ $event->name }}</h1>
            <p class="tanggal">{{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>
        </header>

        <div class="isi">
            <div class="penerima">
                @if($mahasiswa->hasFotoWisuda())
                    <img class="foto" src="{{ $mahasiswa->foto_wisuda_url }}" alt="Foto {{ $mahasiswa->nama }}">
                @endif
                <div>
                    <p class="yth">Kepada Yth.</p>
                    <p class="nama serif">{{ $mahasiswa->nama }}</p>
                    <p class="jabatan">NPM {{ $mahasiswa->npm }}</p>
                    <p class="instansi">{{ $mahasiswa->program_studi }}</p>
                </div>
            </div>

            <p class="pengantar">Dengan hormat,</p>
            <p class="pengantar-isi">
                Melalui surat ini Universitas Sangga Buana YPKP mengundang Saudara untuk mengikuti
                <strong>{{ $event->name }}</strong>
                yang diselenggarakan pada waktu dan tempat sebagaimana tercantum di bawah ini.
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
                    <dt>Nomor kursi</dt>
                    <dd>{{ $mahasiswa->nomor_kursi ?? 'Belum ditentukan' }}</dd>
                </div>
            </dl>

            @if($event->location_lat && $event->location_lng)
                <div class="peta">
                    <p>Peta lokasi</p>
                    <iframe
                        title="Peta lokasi acara"
                        loading="lazy"
                        src="https://www.google.com/maps/embed/v1/place?key={{ config('services.google_maps.api_key') }}&q={{ $event->location_lat }},{{ $event->location_lng }}&zoom=15"
                        allowfullscreen>
                    </iframe>
                </div>
            @endif

            {{-- Dua sisi: penjelasan dan tombol unduh di kiri, QR di kanan (menumpuk di HP). --}}
            <section class="kehadiran dua-sisi">
                <div class="teks">
                <h2>
                    <span class="ikon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>
                            <path d="M14 14h3v3h-3zM20 14v.01M14 20v.01M17.5 20h3.5v-2.5" stroke-linecap="round"/>
                        </svg>
                    </span>
                    QR Code Absensi &amp; Konsumsi
                </h2>
                <p class="petunjuk">Tunjukkan QR Code ini kepada panitia saat absensi pagi dan pengambilan konsumsi sore.</p>
                <a class="tombol unduh" href="{{ route('invitation.download', ['token' => $token]) }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11m0 0l-4-4m4 4l4-4M5 19h14"/></svg>
                    Unduh undangan
                </a>
                </div>

                <div class="kotak">
                    <div class="kode">
                        <img src="{{ $qrCodes['mahasiswa'] }}" alt="QR Code absensi dan konsumsi untuk {{ $mahasiswa->nama }}">
                    </div>
                </div>
            </section>

            <div class="catatan">
                <p>Catatan</p>
                <ul>
                    <li>Simpan halaman ini atau unduh PDF untuk dibawa saat acara wisuda.</li>
                    <li>QR Code yang sama dipindai dua kali: pagi untuk absensi, sore untuk konsumsi.</li>
                    <li>Pastikan membawa undangan ini saat menghadiri acara.</li>
                </ul>
            </div>
        </div>
    </main>

    <p class="kaki">Universitas Sangga Buana YPKP &middot; E-Wisuda</p>
</body>
</html>
