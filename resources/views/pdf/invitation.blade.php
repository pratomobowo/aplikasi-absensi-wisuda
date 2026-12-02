<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Undangan Wisuda - {{ $mahasiswa->nama }}</title>
    @include('pdf.partials.gaya-undangan')
</head>
<body>
    @php
        $fotoPath = $mahasiswa->foto_wisuda ? public_path('storage/graduation-photos/' . $mahasiswa->foto_wisuda) : null;
        $adaFoto = $fotoPath && file_exists($fotoPath);
    @endphp
    <div class="page">
        <div class="kop">
            <div class="logo">
                <img src="{{ public_path('logo-ewisuda-putih.png') }}" alt="Logo">
            </div>
        </div>

        <div class="judul">
            <div class="label">Undangan Wisuda</div>
            <h1 class="serif">{{ $event->name }}</h1>
            <div class="tanggal">{{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</div>
            <div class="aksen"></div>
        </div>

        <div class="kepada {{ $adaFoto ? 'berfoto' : '' }}">
            <div>
                <div class="yth">Kepada Yth.</div>
                <div class="nama serif">{{ $mahasiswa->nama }}</div>
                <div>NPM {{ $mahasiswa->npm }}</div>
                <div class="instansi">{{ $mahasiswa->program_studi }}</div>
            </div>
            @if($adaFoto)
                <img class="foto" src="{{ $fotoPath }}" alt="Foto">
            @endif
        </div>

        <p class="pengantar">Dengan hormat,</p>
        <p class="pengantar-isi">
            Melalui surat ini Universitas Sangga Buana YPKP mengundang Saudara untuk mengikuti
            <strong>{{ $event->name }}</strong> yang diselenggarakan pada waktu dan tempat sebagaimana
            tercantum di bawah ini.
        </p>

        <div class="dua-kolom">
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
                    </dd>
                </div>
                <div>
                    <dt>Nomor kursi</dt>
                    <dd>{{ $mahasiswa->nomor_kursi ?? 'Belum ditentukan' }}</dd>
                </div>
            </dl>

            <div class="kehadiran">
                <h2>QR Code Absensi &amp; Konsumsi</h2>
                <img src="{{ $qrCodes['mahasiswa'] }}" alt="QR Code">
                <div class="cap">Absensi &amp; Konsumsi</div>
            </div>
        </div>

        <div class="catatan">
            <p>Catatan</p>
            <ul>
                <li>Simpan undangan ini untuk dibawa saat acara wisuda.</li>
                <li>QR Code yang sama dipindai dua kali: pagi untuk absensi, sore untuk konsumsi.</li>
                <li>Pastikan membawa undangan ini saat menghadiri acara.</li>
                <li>Kehilangan undangan dapat menyebabkan keterlambatan proses absensi.</li>
            </ul>
        </div>

        <div class="kaki">Universitas Sangga Buana YPKP &middot; E-Wisuda</div>
    </div>
</body>
</html>
