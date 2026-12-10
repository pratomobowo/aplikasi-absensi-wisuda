<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Undangan {{ $event->name }} - {{ $tamu->nama }}</title>

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

    @include('partials.meta-sosial', [
        'judulSosial' => 'Undangan '.$event->name,
        'deskripsiSosial' => collect([
            'Undangan resmi untuk '.$tamu->nama,
            $event->date?->locale('id')->isoFormat('dddd, D MMMM YYYY'),
            $event->location_name,
        ])->filter()->implode(' · '),
        'urlSosial' => request()->url(),
        'acaraSosial' => $event,
        'undanganSosial' => true,
    ])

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
                    <dt>Waktu hadir</dt>
                    <dd>{{ $event->jamHadirTamu() }} WIB</dd>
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
                    <dt>Kursi</dt>
                    <dd>{{ $tamu->kelas_kursi_label ? 'Area '.$tamu->kelas_kursi_label : 'Diarahkan panitia' }}</dd>
                </div>
            </dl>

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
                    QR Code Kehadiran
                </h2>
                <p class="petunjuk">Tunjukkan QR Code ini kepada panitia di meja penerima tamu. QR berlaku untuk satu orang.</p>
                @if($tamu->sudahHadir())
                    <p class="tercatat">Kehadiran tercatat pukul {{ $tamu->hadir_at->format('H.i') }} WIB</p>
                @endif
                <a class="tombol unduh" href="{{ route('tamu-invitation.download', ['token' => $tamu->token]) }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11m0 0l-4-4m4 4l4-4M5 19h14"/></svg>
                    Unduh undangan
                </a>
                </div>

                <div class="kotak">
                    <div class="kode">
                        <img src="{{ $qrCode }}" alt="QR Code kehadiran untuk {{ $tamu->nama }}">
                    </div>
                </div>
            </section>


            <div class="catatan">
                <p>Catatan</p>
                <ul>
                    <li>Simpan halaman ini atau unduh PDF untuk ditunjukkan saat tiba di lokasi.</li>
                    <li>Undangan bersifat pribadi; mohon tidak diteruskan kepada pihak lain.</li>
                    <li>Mohon hadir sesuai waktu hadir yang tertera.</li>
                </ul>
            </div>
        </div>
    </main>

    <p class="kaki">Universitas Sangga Buana YPKP &middot; E-Wisuda</p>
</body>
</html>
