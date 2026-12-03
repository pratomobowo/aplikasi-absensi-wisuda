{{--
    Tombol "Aksi" dengan menu tarik-turun untuk baris tabel admin.
    Menu memakai Popover API supaya tidak terpotong oleh pembungkus tabel yang bisa digulir;
    posisinya diatur resources/js/app.js. Isi menu: <x-menu-aksi.item>, boleh dibungkus <form>.
--}}
@props(['label' => 'Aksi', 'untuk' => null])
@php($id = 'menu-aksi-' . \Illuminate\Support\Str::random(10))
<button type="button" popovertarget="{{ $id }}"
        @if($untuk) aria-label="{{ $label }} untuk {{ $untuk }}" @endif
        {{ $attributes->class('inline-flex h-9 items-center gap-1.5 whitespace-nowrap rounded-lg border border-gray-300 bg-white pl-3 pr-2 text-sm font-medium text-gray-700 hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600') }}>
    {{ $label }}
    <svg class="h-4 w-4 text-gray-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/>
    </svg>
</button>
<div id="{{ $id }}" popover data-menu-aksi
     class="m-0 min-w-48 rounded-lg border border-gray-200 bg-white p-1 text-sm text-gray-700 shadow-lg [inset:auto]">
    {{ $slot }}
</div>
