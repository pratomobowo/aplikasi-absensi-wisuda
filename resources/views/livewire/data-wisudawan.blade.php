<div>
    <!-- Main Content -->
    <main>
        <!-- Page Header -->
        <section class="relative bg-gradient-to-br from-brand-500 via-brand-600 to-brand-700 pt-32 pb-20 md:pt-40 md:pb-28 overflow-hidden">
            <!-- Decorative elements -->
            <div class="absolute inset-0 overflow-hidden">
                <div class="absolute -top-40 -right-40 w-80 h-80 bg-brand-400 rounded-full mix-blend-multiply filter blur-xl opacity-30"></div>
                <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-brand-400 rounded-full mix-blend-multiply filter blur-xl opacity-30"></div>
                <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-80 h-80 bg-brand-400 rounded-full mix-blend-multiply filter blur-xl opacity-20"></div>
            </div>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <div class="inline-flex items-center px-4 py-2 bg-white/10 backdrop-blur-sm rounded-full text-white text-sm font-medium mb-6 md:mb-8 border border-white/20">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    Informasi Wisudawan
                </div>
                <h1 class="text-4xl sm:text-5xl md:text-6xl lg:text-7xl font-bold text-white mb-4 md:mb-6 leading-tight">
                    Data Wisudawan
                </h1>
                <p class="text-lg sm:text-xl md:text-2xl text-brand-50 max-w-3xl mx-auto leading-relaxed">
                    Daftar calon wisudawan Universitas Sangga Buana
                    @if($acaraDipilih)
                        <span class="block text-base sm:text-lg text-brand-100 mt-2">{{ $acaraDipilih->name }} &middot; {{ $acaraDipilih->date->translatedFormat('d F Y') }}</span>
                    @endif
                </p>
            </div>
        </section>
        
        <!-- Content Section -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <!-- Search and Filter Section -->
            <div class="bg-white rounded-xl shadow-md p-6 mb-8">
                @if($acaraList->count() > 1)
                    <div class="mb-4 pb-4 border-b border-gray-100">
                        <label for="acara" class="block text-sm font-medium text-gray-700 mb-2">
                            Periode Wisuda
                        </label>
                        <select
                            id="acara"
                            wire:change="pilihAcara($event.target.value)"
                            class="w-full md:w-auto md:min-w-96 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-brand-500 focus:border-transparent"
                        >
                            @foreach($acaraList as $item)
                                <option value="{{ $item->id }}" @selected($acaraDipilih && $acaraDipilih->id === $item->id)>
                                    {{ $item->name }} ({{ $item->date->translatedFormat('d F Y') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                    <!-- Search Input -->
                    <div class="md:col-span-2 lg:col-span-2">
                        <label for="search" class="block text-sm font-medium text-gray-700 mb-2">
                            Cari Wisudawan
                        </label>
                        <div class="relative">
                            <input
                                type="text"
                                id="search"
                                wire:model.live.debounce.300ms="search"
                                placeholder="Cari berdasarkan nama atau NPM..."
                                class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-brand-500 focus:border-transparent"
                            >
                            <svg class="absolute left-3 top-2.5 h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </div>
                    </div>

                    <!-- Program Studi Filter -->
                    <div>
                        <label for="prodi" class="block text-sm font-medium text-gray-700 mb-2">
                            Program Studi
                        </label>
                        <select
                            id="prodi"
                            wire:model.live="programStudi"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-brand-500 focus:border-transparent"
                        >
                            <option value="">Semua Prodi</option>
                            @foreach($programStudiList as $prodi)
                                <option value="{{ $prodi }}">{{ $prodi }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Yudisium Filter -->
                    <div>
                        <label for="yudisium" class="block text-sm font-medium text-gray-700 mb-2">
                            Yudisium
                        </label>
                        <select
                            id="yudisium"
                            wire:model.live="yudisium"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-brand-500 focus:border-transparent"
                        >
                            <option value="">Semua Yudisium</option>
                            @foreach($yudisiumList as $yud)
                                <option value="{{ $yud }}">{{ $yud }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Sort IPK Filter -->
                    <div>
                        <label for="sortIpk" class="block text-sm font-medium text-gray-700 mb-2">
                            Urutkan IPK
                        </label>
                        <select
                            id="sortIpk"
                            wire:model.live="sortIpk"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-brand-500 focus:border-transparent"
                        >
                            <option value="">Default (A-Z)</option>
                            <option value="tertinggi">IPK Tertinggi</option>
                            <option value="terendah">IPK Terendah</option>
                        </select>
                    </div>
                </div>

                <!-- Reset Button -->
                @if($search || $programStudi || $yudisium || $sortIpk)
                    <div class="mt-4">
                        <button
                            wire:click="resetFilters"
                            class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors duration-200"
                        >
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            Reset Filter
                        </button>
                    </div>
                @endif
            </div>
            
            <!-- Results Count -->
            <div class="mb-6">
                <p class="text-gray-600">
                    Menampilkan <span class="font-semibold text-gray-900">{{ $mahasiswa->total() }}</span> wisudawan
                </p>
            </div>
            
            <!-- Mahasiswa Table -->
            @if($mahasiswa->count() > 0)
                <div class="bg-white rounded-xl shadow-md overflow-hidden mb-8 relative" wire:key="mahasiswa-table">
                    <!-- Inline Loading Overlay -->
                    <div wire:loading class="absolute inset-0 bg-white/70 backdrop-blur-sm flex items-center justify-center z-10 transition-opacity duration-200">
                        <div class="flex items-center space-x-3 bg-white rounded-lg shadow-lg px-6 py-4">
                            <svg class="animate-spin h-5 w-5 text-brand-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span class="text-gray-700 font-medium">Memuat data...</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        No
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        NPM
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Nama
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Program Studi
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        IPK
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Yudisium
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Judul Skripsi/Thesis
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($mahasiswa as $index => $mhs)
                                    <tr wire:key="mahasiswa-{{ $mhs->id }}" class="hover:bg-gray-50 transition-colors duration-150">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $mahasiswa->firstItem() + $index }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            {{ $mhs->npm }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            {{ $mhs->nama }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $mhs->program_studi }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-semibold">
                                            {{ sprintf('%.2f', $mhs->ipk) }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            @if($mhs->yudisium)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                                    {{ $mhs->yudisium === 'Dengan Pujian' ? 'bg-yellow-100 text-yellow-800' : 
                                                       ($mhs->yudisium === 'Sangat Memuaskan' ? 'bg-green-100 text-green-800' : 'bg-brand-100 text-brand-800') }}">
                                                    {{ $mhs->yudisium }}
                                                </span>
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500 max-w-md">
                                            <div class="line-clamp-2" title="{{ strip_tags($mhs->judul_skripsi) }}">
                                                {{ strip_tags($mhs->judul_skripsi) ?? '-' }}
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Pagination -->
                <div class="mt-8 relative" wire:key="pagination">
                    <div wire:loading class="absolute -top-8 left-1/2 transform -translate-x-1/2">
                        <div class="flex items-center space-x-2 bg-brand-50 text-brand-700 px-4 py-2 rounded-full shadow-sm text-sm">
                            <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span class="font-medium">Memuat...</span>
                        </div>
                    </div>
                    {{ $mahasiswa->links() }}
                </div>
            @else
                <!-- Empty State -->
                <div class="bg-white rounded-xl shadow-md p-12 text-center">
                    <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                    </svg>
                    <h3 class="text-xl font-semibold text-gray-900 mb-2">Tidak ada data ditemukan</h3>
                    <p class="text-gray-600 mb-6">Coba ubah filter pencarian Anda</p>
                    @if($search || $programStudi)
                        <button 
                            wire:click="resetFilters"
                            class="inline-flex items-center px-6 py-3 bg-brand-600 text-white font-medium rounded-lg hover:bg-brand-700 transition-colors duration-200"
                        >
                            Reset Filter
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </main>
</div>
