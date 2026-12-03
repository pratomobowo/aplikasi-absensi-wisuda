{{--
    Meta Open Graph dan Twitter supaya tautan yang dibagikan tampil dengan kartu bergambar.

    Parameter (semua opsional):
    - judulSosial, deskripsiSosial, urlSosial
    - acaraSosial: GraduationEvent untuk kartu acara, false untuk kartu umum,
      kosong untuk acara publik terdekat (kartu umum bila tidak ada).
    - undanganSosial: true untuk kartu acara berlabel "Undangan".
--}}
@php
    $namaSitus = 'E-Wisuda '.config('kampus.nama');
    $judulSosial ??= $namaSitus;
    $deskripsiSosial ??= 'Jadwal dan tempat acara, daftar wisudawan, alur acara, buku wisuda, dan undangan wisudawan.';
    $urlSosial ??= url()->current();

    if (! isset($acaraSosial)) {
        $acaraSosial = \App\Models\GraduationEvent::publik();
    }
    $acaraKartu = $acaraSosial instanceof \App\Models\GraduationEvent ? $acaraSosial : null;
    $undanganSosial = (bool) ($undanganSosial ?? false);

    $gambarSosial = app(\App\Services\GambarSosial::class);
    $gambarSosial->siapkan($acaraKartu, $undanganSosial);
    $urlGambarSosial = $gambarSosial->url($acaraKartu, $undanganSosial);
    $altGambarSosial = $acaraKartu
        ? ($undanganSosial ? 'Undangan ' : '').$acaraKartu->name.', '.$acaraKartu->date?->locale('id')->isoFormat('D MMMM YYYY')
        : $namaSitus;
@endphp
    <meta property="og:site_name" content="{{ $namaSitus }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $judulSosial }}">
    <meta property="og:description" content="{{ $deskripsiSosial }}">
    <meta property="og:url" content="{{ $urlSosial }}">
    <meta property="og:image" content="{{ $urlGambarSosial }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="{{ \App\Services\GambarSosial::LEBAR }}">
    <meta property="og:image:height" content="{{ \App\Services\GambarSosial::TINGGI }}">
    <meta property="og:image:alt" content="{{ $altGambarSosial }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $judulSosial }}">
    <meta name="twitter:description" content="{{ $deskripsiSosial }}">
    <meta name="twitter:image" content="{{ $urlGambarSosial }}">
