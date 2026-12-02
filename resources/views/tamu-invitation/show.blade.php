<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Undangan {{ $event->name }} - {{ $tamu->nama }}</title>

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

    <meta property="og:type" content="website">
    <meta property="og:title" content="Undangan {{ $event->name }}">
    <meta property="og:description" content="Undangan resmi untuk {{ $tamu->nama }}">
    <meta property="og:url" content="{{ request()->url() }}">
    @if($event->feature_image)
    <meta property="og:image" content="{{ asset('storage/' . $event->feature_image) }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root { --primary-color: #B43237; --primary-dark: #8B251D; }
        * { font-family: 'Poppins', sans-serif; }
        body { background: linear-gradient(135deg, #f5f5f5 0%, #e9e9e9 100%); }
        .primary-bg { background-color: var(--primary-color); }
        .primary-text { color: var(--primary-color); }
        .icon-circle {
            display: inline-flex; align-items: center; justify-content: center;
            width: 48px; height: 48px; border-radius: 50%; flex-shrink: 0;
            background-color: rgba(180, 50, 55, 0.1); color: var(--primary-color);
        }
        h1, h2, h3, .font-bold { font-weight: 600; }
        .font-semibold { font-weight: 500; }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <div class="max-w-5xl mx-auto px-4 py-8 sm:px-6 lg:px-8">
        <!-- Kepala undangan -->
        <div class="primary-bg text-white rounded-xl shadow-lg p-8 sm:p-10 mb-8">
            <div class="flex flex-col sm:flex-row items-center gap-6">
                <div class="flex-shrink-0">
                    <img src="{{ asset('logo-ewisuda-putih.png') }}" alt="Logo E-Wisuda" class="h-40 w-auto object-contain">
                </div>
                <div class="flex-1 text-center sm:text-left">
                    <p class="text-sm sm:text-base font-semibold text-red-100 mb-2 uppercase tracking-wide">Undangan Resmi</p>
                    <h1 class="text-2xl sm:text-3xl font-bold mb-3">{{ $event->name }}</h1>
                    <p class="text-red-100 text-sm">{{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Tamu -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-lg p-6 sm:p-8">
                <p class="text-sm text-gray-500 mb-1">Kepada Yth.</p>
                <h2 class="text-2xl sm:text-3xl font-bold text-gray-900">{{ $tamu->nama }}</h2>

                @if($tamu->jabatan)
                    <p class="text-base text-gray-700 mt-2">{{ $tamu->jabatan }}</p>
                @endif
                @if($tamu->instansi)
                    <p class="text-base text-gray-600">{{ $tamu->instansi }}</p>
                @endif

                <div class="border-t border-gray-200 my-6"></div>

                <p class="text-gray-700 leading-relaxed">
                    Dengan hormat, Universitas Sangga Buana YPKP mengundang Bapak/Ibu untuk berkenan hadir pada
                    <span class="font-semibold text-gray-900">{{ $event->name }}</span>
                    yang diselenggarakan pada waktu dan tempat sebagaimana tercantum di undangan ini.
                    Kehadiran Bapak/Ibu merupakan kehormatan bagi kami.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mt-6">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Kategori</p>
                        <p class="text-lg font-bold text-gray-900 mt-1">{{ $tamu->kategori_label }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Nomor Kursi</p>
                        <p class="text-lg font-bold text-gray-900 mt-1">{{ $tamu->nomor_kursi ?? 'Diarahkan panitia' }}</p>
                    </div>
                </div>
            </div>

            <!-- Waktu dan tempat -->
            <div class="bg-white rounded-xl shadow-lg p-6 sm:p-8">
                <h3 class="text-xl font-bold primary-text mb-6 flex items-center gap-2">
                    <span class="icon-circle"><i class="fas fa-calendar-alt text-lg"></i></span>
                    Waktu &amp; Tempat
                </h3>

                <div class="space-y-6">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Tanggal</p>
                        <p class="text-base font-bold text-gray-900">{{ $event->date->locale('id')->isoFormat('D MMMM YYYY') }}</p>
                        <p class="text-sm text-gray-600">{{ $event->date->locale('id')->isoFormat('dddd') }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Waktu</p>
                        <p class="text-base font-bold text-gray-900">{{ \Carbon\Carbon::parse($event->time)->format('H:i') }} WIB</p>
                    </div>
                    <div class="border-t border-gray-200"></div>
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Lokasi</p>
                        <p class="text-base font-bold text-gray-900 mb-1">{{ $event->location_name }}</p>
                        @if($event->location_address && $event->location_address !== $event->location_name)
                            <p class="text-sm text-gray-600">{{ $event->location_address }}</p>
                        @endif
                    </div>
                    @if($event->maps_url)
                        <a href="{{ $event->maps_url }}" target="_blank" rel="noopener noreferrer"
                           class="flex items-center justify-center gap-2 w-full primary-bg text-white font-semibold py-3 px-4 rounded-lg hover:brightness-110 transition duration-150">
                            <i class="fas fa-map-location-dot"></i>
                            Buka di Maps
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- QR kehadiran -->
        <div class="bg-white rounded-xl shadow-lg p-6 sm:p-8 mb-8">
            <h2 class="text-2xl font-bold primary-text mb-2 flex items-center gap-3">
                <span class="icon-circle" style="width: 56px; height: 56px;"><i class="fas fa-qrcode text-xl"></i></span>
                QR Code Kehadiran
            </h2>
            <p class="text-gray-600 mb-8 sm:ml-[4.5rem]">Tunjukkan QR Code ini kepada panitia di meja penerima tamu. QR berlaku untuk satu orang.</p>

            <div class="flex justify-center">
                <div class="bg-gradient-to-br from-red-50 to-red-100 rounded-xl p-8 text-center max-w-sm w-full">
                    <div class="bg-white rounded-lg p-6 mb-4 inline-block shadow-lg">
                        <img src="{{ $qrCode }}" alt="QR Code kehadiran tamu" class="w-48 h-48">
                    </div>
                    <div class="primary-bg text-white rounded-lg py-3 px-4">
                        <p class="font-bold">{{ $tamu->kategori_label }}</p>
                        <p class="text-xs text-red-100">Kehadiran</p>
                    </div>

                    @if($tamu->sudahHadir())
                        <p class="text-sm text-green-700 font-semibold mt-4">
                            <i class="fas fa-circle-check"></i>
                            Kehadiran tercatat pukul {{ $tamu->hadir_at->format('H:i') }} WIB
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-4 justify-center mb-8">
            <a href="{{ route('tamu-invitation.download', ['token' => $tamu->token]) }}"
               class="flex items-center justify-center gap-3 primary-bg text-white font-semibold py-4 px-8 rounded-xl shadow-lg hover:brightness-110 transition duration-150">
                <i class="fas fa-download"></i>
                Unduh Undangan PDF
            </a>
        </div>

        <div class="bg-amber-50 border-l-4 border-amber-400 rounded-lg p-6 mb-8">
            <p class="font-bold text-amber-900 mb-2">Mohon Diperhatikan</p>
            <ul class="text-amber-800 text-sm space-y-1 list-disc list-inside">
                <li>Simpan halaman ini atau unduh PDF untuk ditunjukkan saat tiba di lokasi</li>
                <li>Undangan ini bersifat pribadi dan QR Code hanya dapat digunakan satu kali</li>
                <li>Mohon hadir sebelum acara dimulai</li>
            </ul>
        </div>

        <div class="text-center py-6 border-t border-gray-200">
            <p class="text-gray-600 text-sm">&copy; {{ date('Y') }} Sistem Absensi Wisuda Digital</p>
            <p class="text-gray-500 text-xs mt-2">Universitas Sangga Buana YPKP</p>
        </div>
    </div>
</body>
</html>
