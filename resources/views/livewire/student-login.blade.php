<main class="flex min-h-screen flex-col items-center justify-center bg-surface px-4 py-10">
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
                <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-ink">Masuk wisudawan</h1>
                <p class="mt-1 text-sm leading-relaxed text-ink-muted">Untuk melihat undangan, QR Code, dan data wisuda Anda.</p>

                @if (session('sso_error'))
                    <div role="alert" class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        {{ session('sso_error') }}
                    </div>
                @endif

                <form wire:submit="login" class="mt-6 space-y-5">
                    @if ($errors->any())
                        {{-- Setiap kali galat muncul, pindahkan fokus ke isian pertama yang salah. --}}
                        <span hidden wire:key="fokus-galat-{{ microtime(true) }}"
                              x-data x-init="$nextTick(() => $el.closest('form').querySelector('[aria-invalid=true]')?.focus())"></span>
                    @endif

                    <div>
                        <label for="npm" class="block text-sm font-semibold text-ink">NPM</label>
                        <input type="text" id="npm" wire:model="npm" placeholder="2023040123"
                               autocomplete="username" autocapitalize="none" spellcheck="false" autofocus
                               @error('npm') aria-invalid="true" aria-describedby="npm-galat" @enderror
                               class="mt-1.5 w-full rounded-lg border bg-white px-3.5 py-2.5 text-base text-ink placeholder:text-gray-500 {{ $errors->has('npm') ? 'border-red-600' : 'border-gray-300' }}">
                        @error('npm')
                            <p id="npm-galat" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ lihat: false }">
                        <label for="password" class="block text-sm font-semibold text-ink">Password</label>
                        <div class="relative mt-1.5">
                            <input id="password" wire:model="password" type="password" x-bind:type="lihat ? 'text' : 'password'"
                                   autocomplete="current-password"
                                   @error('password') aria-invalid="true" aria-describedby="password-galat" @enderror
                                   class="w-full rounded-lg border bg-white py-2.5 pl-3.5 pr-12 text-base text-ink {{ $errors->has('password') ? 'border-red-600' : 'border-gray-300' }}">
                            <button type="button" x-on:click="lihat = !lihat" aria-label="Tampilkan password" x-bind:aria-pressed="lihat.toString()" aria-pressed="false"
                                    class="absolute inset-y-0 right-1 my-auto flex h-10 w-10 items-center justify-center rounded-md text-gray-600 hover:text-ink">
                                <svg x-show="!lihat" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <svg x-show="lihat" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.1A9.8 9.8 0 0112 5c4.5 0 8.3 2.9 9.5 7a10 10 0 01-2.6 4.1M6.6 6.6A10 10 0 002.5 12c1.3 4.1 5 7 9.5 7a9.8 9.8 0 005.4-1.6"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p id="password-galat" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex items-center gap-2.5 text-sm text-ink">
                        <input type="checkbox" wire:model="remember" class="h-4 w-4 accent-accent">
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" wire:loading.attr="disabled" wire:target="login"
                            class="flex w-full items-center justify-center gap-2 rounded-lg bg-accent px-4 py-3 font-semibold text-white hover:bg-accent-strong disabled:opacity-70">
                        <span wire:loading.remove wire:target="login">Masuk</span>
                        <span wire:loading wire:target="login" class="inline-flex items-center gap-2">
                            <svg class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            Memproses…
                        </span>
                    </button>
                </form>

                @if (app(\App\Services\SsoService::class)->aktif())
                    <div class="mt-6 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.05em] text-ink-muted">
                        <span class="h-px flex-1 bg-line"></span>atau<span class="h-px flex-1 bg-line"></span>
                    </div>
                    <a href="{{ route('sso.masuk', ['dari' => 'student']) }}"
                       class="mt-4 block w-full rounded-lg border border-gray-300 px-4 py-3 text-center font-semibold text-ink hover:bg-surface">
                        Masuk dengan SSO USB YPKP
                    </a>
                @endif

                <p class="mt-6 border-t border-line pt-5 text-sm leading-relaxed text-ink-muted">
                    Password awal diberikan panitia. Lupa password atau NPM tidak dikenali? Hubungi panitia di
                    <a href="mailto:{{ config('kampus.email') }}" class="font-semibold text-accent-strong underline underline-offset-4 hover:text-ink">{{ config('kampus.email') }}</a>.
                </p>
            </div>
        </div>

        <p class="mt-6 text-center text-xs text-ink-muted">&copy; {{ date('Y') }} {{ config('kampus.nama') }}</p>
    </div>
</main>
