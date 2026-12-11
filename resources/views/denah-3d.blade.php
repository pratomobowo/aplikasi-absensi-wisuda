@extends('layouts.public')

@section('title', 'Denah 3D - E-Wisuda '.config('kampus.nama'))
@section('body_class', 'bg-white')
@section('footer_class', '')

@section('content')
<main class="pt-16 lg:pt-20">
    @if ($denah)
        <section aria-label="Denah 3D {{ $acara->name }}" class="d3">
            <canvas id="d3-kanvas" class="d3-kanvas" aria-label="Denah 3D ruang wisuda. Seret untuk memutar, gulir atau cubit untuk memperbesar."></canvas>

            <div class="d3-panel d3-cari">
                <p class="d3-kicker">Denah 3D</p>
                <h1 class="d3-judul">{{ $acara->name }}</h1>
                <p class="d3-sub">{{ $acara->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }} · {{ $acara->location_name }}</p>
                <form id="d3-form" class="d3-form" role="search">
                    <label for="d3-q" class="sr-only">NPM atau kode kursi</label>
                    <input id="d3-q" class="d3-input" autocomplete="off" inputmode="text" maxlength="16" placeholder="NPM atau kode kursi">
                    <button type="submit" class="d3-tombol">Cari</button>
                </form>
                <p id="d3-hasil" class="d3-hasil" aria-live="polite">Ketik NPM wisudawan, atau kode kursi dari undangan digital.</p>
            </div>

            <details class="d3-panel d3-legenda" id="d3-legenda">
                <summary>Warna blok kursi</summary>
                <ul id="d3-lg"></ul>
            </details>

            <div class="d3-panel d3-tampilan" role="group" aria-label="Sudut pandang">
                <button type="button" class="d3-tombol-lain" data-v="awal">Semua</button>
                <button type="button" class="d3-tombol-lain" data-v="atas">Atas</button>
                <button type="button" class="d3-tombol-lain" data-v="panggung">Panggung</button>
                <button type="button" class="d3-tombol-lain" data-v="tamu">Kursi tamu</button>
                <button type="button" class="d3-tombol-lain" id="d3-alur" aria-pressed="true">Alur</button>
                <button type="button" class="d3-tombol-lain" id="d3-putar" aria-pressed="false">Putar</button>
            </div>

            <a href="{{ route('layout-wisuda') }}" class="d3-panel d3-kembali">← Layout 2D</a>
            <div id="d3-tip" class="d3-tip" hidden></div>
            <div id="d3-label"></div>
            <div id="d3-muat" class="d3-muat"><span>Menyiapkan denah 3D…</span></div>
            <noscript><p class="d3-muat">Denah 3D butuh JavaScript. Lihat <a href="{{ route('layout-wisuda') }}">layout 2D</a>.</p></noscript>
        </section>
    @else
        <section class="bg-white">
            <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                <h1 class="font-serif text-3xl font-semibold text-ink">Denah 3D belum tersedia</h1>
                <p class="mt-3 max-w-xl leading-relaxed text-ink-muted">
                    {{ $acara ? 'Denah 3D untuk '.$acara->name.' belum disiapkan panitia.' : 'Denah 3D tampil setelah jadwal wisuda berikutnya ditetapkan.' }}
                </p>
                <p class="mt-6"><a href="{{ route('layout-wisuda') }}" class="font-semibold text-accent-strong underline">Lihat layout wisuda</a></p>
            </div>
        </section>
    @endif
</main>
@endsection

@if ($denah)
@push('styles')
<style>
    .d3{position:relative;height:calc(100svh - 4rem);min-height:520px;overflow:hidden;background:#efe9df;font-family:Poppins,ui-sans-serif,system-ui,sans-serif;color:#1f1a17}
    @media(min-width:1024px){.d3{height:calc(100svh - 5rem)}}
    .d3-kanvas{position:absolute;inset:0;width:100%;height:100%;display:block;touch-action:none;outline:none}
    .d3-panel{position:absolute;z-index:2;background:rgba(255,255,255,.92);border:1px solid #e4dfd6;border-radius:14px;box-shadow:0 10px 30px rgba(31,26,23,.12);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}
    .d3-cari{top:16px;left:16px;width:min(360px,calc(100% - 32px));padding:18px}
    .d3-kicker{margin:0;font-size:12px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;color:#932429}
    .d3-judul{margin:4px 0 0;font-family:"Noto Serif",Georgia,serif;font-size:22px;font-weight:600;line-height:1.15;text-wrap:balance}
    .d3-sub{margin:4px 0 14px;font-size:13px;color:#6b635a}
    .d3-form{display:flex;gap:8px}
    .d3-input{flex:1;min-width:0;height:46px;padding:0 14px;border:1px solid #d9d2c6;border-radius:10px;background:#fff;font:600 16px Poppins,sans-serif;text-transform:uppercase;color:#1f1a17}
    .d3-input::placeholder{text-transform:none;font-weight:400;color:#8b8379}
    .d3-tombol{height:46px;padding:0 18px;border:0;border-radius:10px;background:#b43237;color:#fff;font:600 15px Poppins,sans-serif;cursor:pointer;transition:background-color .15s}
    .d3-tombol:hover{background:#932429}
    .d3-hasil{margin:10px 0 0;min-height:20px;font-size:13px;line-height:1.45;color:#4a433c}
    .d3-hasil b{color:#b43237}
    .d3-legenda{left:16px;bottom:16px;width:min(360px,calc(100% - 32px));padding:12px 16px;font-size:13px}
    .d3-legenda summary{cursor:pointer;font-weight:600;min-height:24px}
    .d3-legenda ul{margin:10px 0 2px;padding:0;list-style:none;display:grid;grid-template-columns:1fr 1fr;gap:5px 14px}
    .d3-legenda li{display:flex;gap:8px;align-items:center;line-height:1.3}
    .d3-sw{width:12px;height:12px;flex:none;border-radius:3px;box-shadow:inset 0 0 0 1px rgba(0,0,0,.18)}
    .d3-tampilan{right:16px;bottom:16px;display:flex;flex-wrap:wrap;justify-content:flex-end;gap:6px;padding:8px;max-width:calc(100% - 32px)}
    .d3-tombol-lain{height:40px;padding:0 14px;border:1px solid #e4dfd6;border-radius:9px;background:#fff;color:#1f1a17;font:500 14px Poppins,sans-serif;cursor:pointer}
    .d3-tombol-lain:hover,.d3-tombol-lain[aria-pressed=true]{background:#1f1a17;border-color:#1f1a17;color:#fff}
    .d3-kembali{top:16px;right:16px;padding:9px 14px;font-size:14px;font-weight:600;color:#1f1a17;text-decoration:none}
    .d3 :focus-visible{outline:3px solid #b43237;outline-offset:2px}
    .d3-tip{position:absolute;z-index:3;pointer-events:none;padding:6px 10px;border-radius:8px;background:#1f1a17;color:#fff;font-size:13px;font-weight:600;white-space:nowrap;transform:translate(-50%,-140%)}
    .d3-lbl{position:absolute;z-index:1;pointer-events:none;transform:translate(-50%,-50%);padding:3px 10px;border-radius:999px;background:rgba(31,26,23,.78);color:#fff;font-size:12px;font-weight:600;white-space:nowrap}
    .d3-muat{position:absolute;inset:0;z-index:4;display:grid;place-items:center;background:#efe9df;color:#6b635a;font-weight:600;transition:opacity .6s}
    .d3-muat.selesai{opacity:0;pointer-events:none}
    @media(max-width:640px){
        .d3{height:calc(100svh - 4rem);min-height:560px}
        .d3-cari{padding:14px}.d3-judul{font-size:18px}.d3-sub{margin-bottom:10px}
        .d3-kembali{display:none}
        .d3-legenda{bottom:72px}.d3-legenda:not([open]){width:auto}
        .d3-tampilan{left:16px;right:16px;justify-content:space-between;flex-wrap:nowrap;overflow-x:auto}
        .d3-tombol-lain{padding:0 10px;font-size:13px;flex:none}
        .d3-lbl{font-size:11px}
    }
</style>
@endpush

@push('scripts')
@php
    $dataDenah = ['denah' => $denah, 'acara' => $acara->name, 'kampus' => config('kampus.nama'), 'cari' => route('layout-wisuda.3d.cari')];
@endphp
<script id="d3-data" type="application/json">{!! json_encode($dataDenah, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
<script src="{{ asset('vendor/three/three.min.js') }}"></script>
<script src="{{ asset('vendor/three/OrbitControls.js') }}"></script>
<script src="{{ asset('vendor/three/BufferGeometryUtils.js') }}"></script>
<script src="{{ asset('js/denah3d.js') }}?v={{ filemtime(public_path('js/denah3d.js')) }}"></script>
@endpush
@endif
