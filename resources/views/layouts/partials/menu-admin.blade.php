{{-- Daftar menu panel admin. $menuAdmin: [[judul kelompok|null, [[route, pola aktif, label, path ikon], ...]], ...] --}}
<div class="space-y-5">
    @foreach ($menuAdmin as [$kelompok, $butir])
        <div>
            @if ($kelompok)
                <p class="mb-1 px-3 text-xs font-semibold uppercase tracking-[0.05em] text-gray-500">{{ $kelompok }}</p>
            @endif
            <ul class="space-y-0.5">
                @foreach ($butir as [$rute, $pola, $label, $ikon])
                    @php $aktif = request()->routeIs($pola); @endphp
                    <li>
                        <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif
                           class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm {{ $aktif ? 'bg-primary-50 font-semibold text-primary-800' : 'font-medium text-gray-700 hover:bg-gray-100 hover:text-gray-900' }}">
                            <svg class="h-5 w-5 shrink-0 {{ $aktif ? 'text-primary-700' : 'text-gray-500' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon }}"/>
                            </svg>
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
