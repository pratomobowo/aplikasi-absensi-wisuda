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

                @if ($ssoAktif)
                    <a href="{{ route('sso.masuk', ['dari' => 'student']) }}"
                       class="mt-6 flex w-full items-center justify-center gap-2 rounded-lg bg-accent px-4 py-3 font-semibold text-white hover:bg-accent-strong">
                        Masuk dengan SSO USB YPKP
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    </a>
                @else
                    <div role="status" class="mt-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        Login SSO sedang tidak tersedia. Coba lagi beberapa saat lagi, atau hubungi panitia bila berlanjut.
                    </div>
                @endif

                <p class="mt-6 border-t border-line pt-5 text-sm leading-relaxed text-ink-muted">
                    Tidak bisa masuk dengan SSO, atau akun Anda tidak dikenali sebagai wisudawan? Hubungi panitia di
                    <a href="mailto:{{ config('kampus.email') }}" class="font-semibold text-accent-strong underline underline-offset-4 hover:text-ink">{{ config('kampus.email') }}</a>.
                </p>
            </div>
        </div>

        <p class="mt-6 text-center text-xs text-ink-muted">&copy; {{ date('Y') }} {{ config('kampus.nama') }}</p>
    </div>
</main>
