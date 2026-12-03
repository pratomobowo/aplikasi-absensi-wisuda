<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Buku Wisuda' }}</title>
    @include('partials.meta-sosial', ['judulSosial' => $title ?? 'Buku Wisuda'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-gray-100">
    {{ $slot }}
    @livewireScripts
    @stack('scripts')
</body>
</html>
