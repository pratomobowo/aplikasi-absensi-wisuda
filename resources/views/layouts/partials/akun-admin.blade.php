{{-- Nama pengguna yang masuk dan tombol keluar di panel admin. --}}
<div class="flex items-center justify-between gap-3">
    <div class="min-w-0">
        <p class="break-words text-sm font-semibold text-gray-900">{{ $pengguna->name }}</p>
        <p class="text-xs text-gray-600">{{ $namaPeran }}</p>
    </div>
    <form method="POST" action="{{ route('admin.logout') }}" class="shrink-0">
        @csrf
        <button type="submit" class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-100">
            Keluar
        </button>
    </form>
</div>
