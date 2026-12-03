{{-- Kartu pratinjau tautan 1200x630, dirender Browsershot oleh App\Services\GambarSosial. --}}
@php
    $nama = $acara?->name ?? 'E-Wisuda';
    $panjang = mb_strlen($nama);
    $ukuranJudul = $panjang <= 28 ? 76 : ($panjang <= 44 ? 62 : 50);
    $tanggal = $acara?->date?->locale('id')->isoFormat('dddd, D MMMM YYYY');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:wght@600&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { width: 1200px; height: 630px; overflow: hidden; }
        body {
            position: relative;
            font-family: 'Poppins', sans-serif;
            color: #fff;
            background:
                radial-gradient(900px 520px at 100% 0%, rgba(255, 255, 255, .10), transparent 60%),
                linear-gradient(135deg, #b43237 0%, #9a272c 100%);
            -webkit-font-smoothing: antialiased;
        }
        .segel { position: absolute; right: -80px; bottom: -90px; width: 540px; opacity: .1; }
        .bingkai { position: absolute; inset: 28px; border: 1.5px solid rgba(255, 255, 255, .22); border-radius: 6px; }
        .isi { position: absolute; inset: 0; padding: 72px 88px 64px; display: flex; flex-direction: column; }
        /* Berkas logo punya ruang kosong transparan; margin negatif menyejajarkan logo dengan teks. */
        .logo { height: 104px; width: auto; align-self: flex-start; margin: -20px 0 0 -30px; }
        .tengah { margin-top: auto; max-width: 860px; }
        .label {
            display: inline-flex; align-items: center; gap: 14px;
            font-size: 22px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; color: #f6dfa8;
        }
        .label::before { content: ''; width: 44px; height: 3px; background: #d8b25a; border-radius: 2px; }
        h1 {
            margin-top: 18px;
            font-family: 'Noto Serif', serif; font-weight: 600;
            font-size: {{ $ukuranJudul }}px; line-height: 1.12; letter-spacing: -.01em;
            display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
        }
        .rincian { margin-top: 22px; font-size: 27px; font-weight: 500; color: rgba(255, 255, 255, .92); }
        .rincian span { color: rgba(255, 255, 255, .55); padding: 0 10px; }
        .kaki {
            margin-top: 40px; padding-top: 22px; border-top: 1px solid rgba(255, 255, 255, .25);
            display: flex; justify-content: space-between; font-size: 21px; color: rgba(255, 255, 255, .85);
        }
        .kaki strong { font-weight: 600; color: #fff; }
    </style>
</head>
<body>
    <img class="segel" src="{{ $segel }}" alt="">
    <div class="bingkai"></div>

    <div class="isi">
        <img class="logo" src="{{ $logo }}" alt="">

        <div class="tengah">
            @if ($acara)
                <p class="label">{{ ($undangan ?? false) ? 'Undangan' : 'Acara wisuda' }}</p>
                <h1>{{ $nama }}</h1>
                <p class="rincian">
                    {{ $tanggal }}@if ($acara->location_name)<span>·</span>{{ $acara->location_name }}@endif
                </p>
            @else
                <p class="label">Portal wisuda</p>
                <h1>{{ config('kampus.nama') }}</h1>
                <p class="rincian">Jadwal acara, undangan digital, dan buku wisuda</p>
            @endif
        </div>

        <div class="kaki">
            <strong>{{ $acara ? config('kampus.nama') : 'Portal resmi wisuda' }}</strong>
            <span>{{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'wisuda.usbypkp.ac.id' }}</span>
        </div>
    </div>
</body>
</html>
