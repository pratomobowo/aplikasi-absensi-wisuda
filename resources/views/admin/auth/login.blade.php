<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>Masuk Panel Admin - E-Wisuda</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:wght@600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface font-sans text-ink antialiased">
    @php $ssoAktif = app(\App\Services\SsoService::class)->aktif(); @endphp
    <main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <div class="w-full max-w-md">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-ink-muted hover:text-ink">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Kembali ke beranda
            </a>

            <div class="mt-4 overflow-hidden rounded-2xl border border-line bg-white">
                <div class="bg-accent px-6 py-5">
                    <img src="{{ asset('logo-ewisuda-putih.png') }}" alt="E-Wisuda {{ config('kampus.nama') }}" class="mx-auto h-14 w-auto">
                </div>

                <div class="px-6 py-7 sm:px-8">
                    <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-ink">Masuk panel admin</h1>
                    <p class="mt-1 text-sm leading-relaxed text-ink-muted">Untuk admin dan panitia wisuda.</p>

                    @if (session('sso_error'))
                        <div role="alert" class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                            {{ session('sso_error') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.login') }}" class="mt-6 space-y-5">
                        @csrf

                        <div>
                            <label for="email" class="block text-sm font-semibold text-ink">Email</label>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" required
                                   autocomplete="username" spellcheck="false" placeholder="nama@usbypkp.ac.id"
                                   @if (! $errors->has('password') || $errors->has('email')) autofocus @endif
                                   @error('email') aria-invalid="true" aria-describedby="email-galat" @enderror
                                   class="mt-1.5 w-full rounded-lg border bg-white px-3.5 py-2.5 text-base text-ink placeholder:text-gray-500 {{ $errors->has('email') ? 'border-red-600' : 'border-gray-300' }}">
                            @error('email')
                                <p id="email-galat" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-semibold text-ink">Password</label>
                            <input type="password" name="password" id="password" required autocomplete="current-password"
                                   @if ($errors->has('password') && ! $errors->has('email')) autofocus @endif
                                   @error('password') aria-invalid="true" aria-describedby="password-galat" @enderror
                                   class="mt-1.5 w-full rounded-lg border bg-white px-3.5 py-2.5 text-base text-ink {{ $errors->has('password') ? 'border-red-600' : 'border-gray-300' }}">
                            @error('password')
                                <p id="password-galat" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <label class="flex items-center gap-2.5 text-sm text-ink">
                            <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-accent" @checked(old('remember'))>
                            Ingat saya di perangkat ini
                        </label>

                        <button type="submit" class="w-full rounded-lg bg-accent px-4 py-3 font-semibold text-white hover:bg-accent-strong">
                            Masuk
                        </button>
                    </form>

                    @if ($ssoAktif)
                        <div class="mt-6 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.05em] text-ink-muted">
                            <span class="h-px flex-1 bg-line"></span>atau<span class="h-px flex-1 bg-line"></span>
                        </div>
                        <a href="{{ route('sso.masuk', ['dari' => 'admin']) }}"
                           class="mt-4 block w-full rounded-lg border border-gray-300 px-4 py-3 text-center font-semibold text-ink hover:bg-surface">
                            Masuk dengan SSO USB YPKP
                        </a>
                        <p class="mt-2 text-center text-xs text-ink-muted">Panitia terdaftar serta admin SSO kampus.</p>
                    @endif
                </div>
            </div>

            <p class="mt-6 text-center text-xs text-ink-muted">&copy; {{ date('Y') }} {{ config('kampus.nama') }}</p>
        </div>
    </main>
</body>
</html>
