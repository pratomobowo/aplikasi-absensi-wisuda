@php
    $wajibGanti = ! auth('mahasiswa')->user()?->hasChangedPassword();
    $kolom = [
        ['current_password', 'Password saat ini', 'current-password', null],
        ['new_password', 'Password baru', 'new-password', 'Minimal 8 karakter dan berbeda dari password saat ini.'],
        ['confirm_password', 'Ulangi password baru', 'new-password', null],
    ];
@endphp
<main class="flex min-h-screen flex-col items-center justify-center bg-surface px-4 py-10">
    <div class="w-full max-w-md">
        @unless ($wajibGanti)
            <a href="{{ route('student.dashboard') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-ink-muted hover:text-ink">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Kembali ke dashboard
            </a>
        @endunless

        <div class="mt-4 overflow-hidden rounded-2xl border border-line bg-white">
            <div class="bg-accent px-6 py-5">
                <img src="{{ asset('logo-ewisuda-putih.png') }}" alt="E-Wisuda {{ config('kampus.nama') }}" class="mx-auto h-14 w-auto">
            </div>

            <div class="px-6 py-7 sm:px-8">
                <h1 class="font-serif text-2xl font-semibold leading-tight tracking-[-0.01em] text-ink">Ubah password</h1>
                <p class="mt-1 text-sm leading-relaxed text-ink-muted">
                    @if ($wajibGanti)
                        Ini pertama kali Anda masuk. Ganti password awal dari panitia dengan password milik Anda sendiri sebelum melanjutkan.
                    @else
                        Ganti password akun E-Wisuda Anda. Setelah disimpan, gunakan password baru saat masuk berikutnya.
                    @endif
                </p>

                <form wire:submit="changePassword" class="mt-6 space-y-5">
                    @if ($errors->any())
                        {{-- Setiap kali galat muncul, pindahkan fokus ke isian pertama yang salah. --}}
                        <span hidden wire:key="fokus-galat-{{ microtime(true) }}"
                              x-data x-init="$nextTick(() => $el.closest('form').querySelector('[aria-invalid=true]')?.focus())"></span>
                    @endif

                    @foreach ($kolom as [$nama, $label, $isiOtomatis, $petunjuk])
                        @php
                            $galat = $errors->has($nama);
                            $keterangan = trim(($petunjuk ? $nama.'-petunjuk ' : '').($galat ? $nama.'-galat' : ''));
                        @endphp
                        <div>
                            <label for="{{ $nama }}" class="block text-sm font-semibold text-ink">{{ $label }}</label>
                            <input type="password" id="{{ $nama }}" wire:model="{{ $nama }}" autocomplete="{{ $isiOtomatis }}"
                                   @if ($loop->first && ! $errors->any()) autofocus @endif
                                   @if ($galat) aria-invalid="true" @endif
                                   @if ($keterangan) aria-describedby="{{ $keterangan }}" @endif
                                   class="mt-1.5 w-full rounded-lg border bg-white px-3.5 py-2.5 text-base text-ink {{ $galat ? 'border-red-600' : 'border-gray-300' }}">
                            @if ($petunjuk)
                                <p id="{{ $nama }}-petunjuk" class="mt-1.5 text-sm text-ink-muted">{{ $petunjuk }}</p>
                            @endif
                            @error($nama)
                                <p id="{{ $nama }}-galat" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div role="status">
                        @if ($message)
                            <p class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ $message }}</p>
                        @endif
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:target="changePassword"
                            class="flex w-full items-center justify-center gap-2 rounded-lg bg-accent px-4 py-3 font-semibold text-white hover:bg-accent-strong disabled:opacity-70">
                        <span wire:loading.remove wire:target="changePassword">Simpan password baru</span>
                        <span wire:loading wire:target="changePassword" class="inline-flex items-center gap-2">
                            <svg class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            Menyimpan…
                        </span>
                    </button>
                </form>

                <form action="{{ route('student.logout') }}" method="POST" class="mt-6 border-t border-line pt-5">
                    @csrf
                    <button type="submit" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-ink hover:bg-surface">
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        <p class="mt-6 text-center text-xs text-ink-muted">&copy; {{ date('Y') }} {{ config('kampus.nama') }}</p>
    </div>
</main>
