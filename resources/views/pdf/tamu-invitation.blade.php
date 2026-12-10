<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Undangan {{ $event->name }} - {{ $tamu->nama }}</title>
    @include('pdf.partials.gaya-undangan')
</head>
<body>
    <div class="page">
        <div class="kop">
            <div class="logo">
                <img src="{{ public_path('logo-ewisuda-putih.png') }}" alt="Logo">
            </div>
        </div>

        <div class="judul">
            <div class="label">Undangan Resmi</div>
            <h1 class="serif">{{ $event->name }}</h1>
            <div class="tanggal">{{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</div>
            <div class="aksen"></div>
        </div>

        <div class="kepada">
            <div class="yth">Kepada Yth.</div>
            <div class="nama serif">{{ $tamu->nama }}</div>
            @if($tamu->jabatan)<div>{{ $tamu->jabatan }}</div>@endif
            @if($tamu->instansi)<div class="instansi">{{ $tamu->instansi }}</div>@endif
        </div>

        <p class="pengantar">Dengan hormat,</p>
        <p class="pengantar-isi">
            Melalui surat ini Universitas Sangga Buana YPKP mengundang Bapak/Ibu untuk berkenan hadir pada
            <strong>{{ $event->name }}</strong> yang diselenggarakan pada waktu dan tempat sebagaimana
            tercantum di bawah ini. Kehadiran Bapak/Ibu merupakan kehormatan bagi kami.
        </p>

        <div class="dua-kolom">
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

            <div class="kehadiran">
                <h2>QR Code Kehadiran</h2>
                <img src="{{ $qrCode }}" alt="QR Code">
                <div class="cap">Berlaku untuk satu orang</div>
            </div>
        </div>

        <div class="catatan">
            <p>Catatan</p>
            <ul>
                <li>Tunjukkan QR Code ini kepada panitia di meja penerima tamu.</li>
                <li>Undangan bersifat pribadi; mohon tidak diteruskan kepada pihak lain.</li>
                <li>Mohon hadir sesuai waktu hadir yang tertera.</li>
            </ul>
        </div>

        <div class="kaki">Universitas Sangga Buana YPKP &middot; E-Wisuda</div>
    </div>
</body>
</html>
