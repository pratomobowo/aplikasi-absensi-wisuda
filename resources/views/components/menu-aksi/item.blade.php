{{-- Satu pilihan di <x-menu-aksi>: tautan bila ada href, selain itu tombol kirim formulir. --}}
@props(['href' => null, 'bahaya' => false])
@php
    $kelas = 'flex w-full items-center whitespace-nowrap rounded-md px-3 py-2 text-left focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-600 '
        . ($bahaya ? 'text-red-700 hover:bg-red-50' : 'text-gray-700 hover:bg-gray-100');
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class($kelas) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($kelas) }}>{{ $slot }}</button>
@endif
