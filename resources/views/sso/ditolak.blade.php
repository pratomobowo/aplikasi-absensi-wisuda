<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Akun tidak terdaftar - E-Wisuda</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @include('sso.partials.gaya')
</head>
<body>
    <main class="kartu">
        <div class="kop"><img src="{{ asset('logo-ewisuda-putih.png') }}" alt="E-Wisuda Universitas Sangga Buana YPKP"></div>
        <div class="isi">
            <h1>Akun Anda tidak terdaftar di E-Wisuda</h1>
            <p>E-Wisuda hanya bisa dibuka oleh wisudawan dan panitia wisuda yang terdaftar. Akun SSO berikut tidak termasuk keduanya.</p>

            <dl>
                @if($identitas['nama'])
                    <div><dt>Nama</dt><dd>{{ $identitas['nama'] }}</dd></div>
                @endif
                @if($identitas['nim'])
                    <div><dt>NIM</dt><dd>{{ $identitas['nim'] }}</dd></div>
                @endif
                @if($identitas['nip'])
                    <div><dt>NIP</dt><dd>{{ $identitas['nip'] }}</dd></div>
                @endif
            </dl>

            <p>Bila Anda wisudawan atau panitia, hubungi panitia wisuda supaya data Anda didaftarkan.</p>

            <div class="aksi">
                @if($urlKeluar)
                    <a class="tombol" href="{{ $urlKeluar }}">Keluar dari SSO</a>
                @endif
                <a class="tombol garis" href="{{ url('/') }}">Kembali ke beranda</a>
            </div>
        </div>
    </main>
</body>
</html>
