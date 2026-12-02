<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Pilih peran - E-Wisuda</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @include('sso.partials.gaya')
</head>
<body>
    <main class="kartu">
        <div class="kop"><img src="{{ asset('logo-ewisuda-putih.png') }}" alt="E-Wisuda Universitas Sangga Buana YPKP"></div>
        <div class="isi">
            <h1>Masuk sebagai apa?</h1>
            <p>{{ $identitas['nama'] ?? 'Anda' }} terdaftar sebagai wisudawan dan juga {{ $panitia->isEmpty() ? 'admin SSO' : 'panitia' }}. Pilih salah satu; untuk berganti, keluar lalu masuk lagi.</p>

            <form class="aksi" method="POST" action="{{ route('sso.pilih') }}">
                @csrf
                <button class="tombol" type="submit" name="sebagai" value="wisudawan">
                    Wisudawan
                    <small>Undangan, QR Code, dan data wisuda saya</small>
                </button>
                <button class="tombol garis" type="submit" name="sebagai" value="panitia">
                    {{ ($identitas['admin_sso'] ?? false) ? 'Admin' : 'Panitia' }}
                    <small>{{ ($identitas['admin_sso'] ?? false) ? 'Panel admin E-Wisuda' : $panitia->pluck('graduationEvent.name')->filter()->unique()->implode(', ') }}</small>
                </button>
            </form>
        </div>
    </main>
</body>
</html>
