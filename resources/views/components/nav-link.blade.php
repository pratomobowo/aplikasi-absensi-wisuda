@props([
    'href' => '#',
    'active' => false,
])

@php
    // Aktif bila ditandai, atau bila alamatnya sama dengan halaman yang sedang dibuka.
    if (! $active && $href !== '#') {
        $jalur = trim((string) parse_url($href, PHP_URL_PATH), '/');
        $active = $jalur !== '' && (request()->is($jalur) || request()->is($jalur.'/*'));
    }

    $classes = 'inline-flex h-full items-center border-b-2 px-3 text-[0.9375rem] font-medium transition-colors duration-150 '
        .($active ? 'border-accent text-ink' : 'border-transparent text-ink-muted hover:text-ink');
@endphp

<a href="{{ $href }}" @if($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
