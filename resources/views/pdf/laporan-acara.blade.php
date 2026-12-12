<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan {{ $event->name }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body {
            font-family: 'Liberation Sans', Helvetica, Arial, sans-serif;
            color: #1f1a17; font-size: 9.5pt; line-height: 1.45;
        }
        .serif { font-family: 'Noto Serif', 'Liberation Serif', 'Times New Roman', serif; }

        /* Kop: logo dipotong tepat pada isinya (file logo punya tepi kosong yang lebar). */
        .kop { background: #B43237; padding: 4mm 8mm; }
        .kop .logo { width: 56mm; aspect-ratio: 1748 / 452; margin: 0 auto; position: relative; overflow: hidden; }
        .kop .logo img { position: absolute; width: 124.26%; max-width: none; left: -11.61%; top: -29.42%; }

        .judul { text-align: center; margin-top: 6mm; }
        .judul .label { font-size: 8.5pt; font-weight: 500; letter-spacing: 3pt; text-transform: uppercase; color: #B43237; }
        .judul h1 { font-size: 17pt; font-weight: 600; line-height: 1.25; margin-top: 2mm; }
        .judul .keterangan { color: #6b635a; margin-top: 1mm; }
        .judul .aksen { width: 15mm; height: 0.6mm; background: #b8923a; margin: 4mm auto 0; }

        h2 {
            font-size: 10.5pt; font-weight: 700; color: #932429; margin: 7mm 0 2mm;
            padding-bottom: 1.2mm; border-bottom: 0.3mm solid #b8923a; break-after: avoid;
        }

        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; }
        th, td { padding: 1.6mm 2mm; text-align: left; vertical-align: top; border-bottom: 0.2mm solid #e4dfd6; }
        th { font-size: 8pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3pt; color: #6b635a; border-bottom: 0.3mm solid #1f1a17; }
        td.angka, th.angka { text-align: right; white-space: nowrap; }
        td.no, th.no { width: 9mm; color: #6b635a; }
        tr.jumlah td { font-weight: 700; border-top: 0.3mm solid #1f1a17; border-bottom: none; }
        td small { display: block; color: #6b635a; font-size: 8pt; }
        .hadir { color: #166534; font-weight: 700; }
        .belum { color: #6b635a; }
        .kosong { color: #6b635a; font-style: italic; padding: 3mm 2mm; }

        .catatan { margin-top: 3mm; font-size: 8.5pt; color: #6b635a; }
        .cetak { margin-top: 8mm; font-size: 8.5pt; color: #6b635a; }
    </style>
</head>
<body>
    @php
        $r = $ringkasan;
        $persen = fn ($nilai) => rtrim(rtrim(number_format($nilai, 1, ',', '.'), '0'), ',') . '%';
        $bagi = fn ($jumlah, $total) => $persen(\App\Services\LaporanAcaraService::persen($jumlah, $total));
        $jam = fn ($waktu) => $waktu?->format('H.i');
        $daftarHadir = $wisudawan->whereNotNull('hadir_at')->count();
    @endphp

    <div class="kop">
        <div class="logo">
            <img src="{{ public_path('logo-ewisuda-putih.png') }}" alt="Logo">
        </div>
    </div>

    <div class="judul">
        <div class="label">Laporan Kehadiran</div>
        <h1 class="serif">{{ $event->name }}</h1>
        <div class="keterangan">
            {{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}@if($event->location_name) &middot; {{ $event->location_name }}@endif
        </div>
        <div class="aksen"></div>
    </div>

    <h2>Ringkasan Kehadiran</h2>
    <table>
        <thead>
            <tr>
                <th>Kelompok</th>
                <th class="angka">Jumlah</th>
                <th class="angka">Hadir</th>
                <th class="angka">Belum hadir</th>
                <th class="angka">Persentase hadir</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Wisudawan</td>
                <td class="angka">{{ $r['wisudawan']['total'] }}</td>
                <td class="angka">{{ $r['wisudawan']['hadir'] }}</td>
                <td class="angka">{{ $r['wisudawan']['belum'] }}</td>
                <td class="angka">{{ $persen($r['wisudawan']['persen']) }}</td>
            </tr>
            <tr>
                <td>Tamu undangan</td>
                <td class="angka">{{ $r['tamu']['total'] }}</td>
                <td class="angka">{{ $r['tamu']['hadir'] }}</td>
                <td class="angka">{{ $r['tamu']['belum'] }}</td>
                <td class="angka">{{ $r['tamu']['total'] > 0 ? $persen($r['tamu']['persen']) : '-' }}</td>
            </tr>
            @foreach($r['tamu']['per_kategori'] as $kategori)
                <tr>
                    <td>&nbsp;&nbsp;&nbsp;&ndash; {{ $kategori['label'] }}</td>
                    <td class="angka">{{ $kategori['total'] }}</td>
                    <td class="angka">{{ $kategori['hadir'] }}</td>
                    <td class="angka">{{ $kategori['total'] - $kategori['hadir'] }}</td>
                    <td class="angka">{{ $bagi($kategori['hadir'], $kategori['total']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @if($r['arsip']['total'] > 0)
        <p class="catatan">{{ $r['arsip']['total'] }} tiket arsip acara ini sudah tidak punya data wisudawan; tetap dihitung pada angka wisudawan dan konsumsi, tetapi tidak ada di rekap program studi.</p>
    @endif
    @if($r['pendamping'] > 0)
        <p class="catatan">Acara ini juga mencatat {{ $r['pendamping'] }} scan pendamping, di luar angka wisudawan.</p>
    @endif

    <h2>Konsumsi Wisudawan</h2>
    <table>
        <thead>
            <tr>
                <th>Pengambilan</th>
                <th class="angka">Jumlah wisudawan</th>
                <th class="angka">Sudah ambil</th>
                <th class="angka">Belum ambil</th>
                <th class="angka">Persentase ambil</th>
            </tr>
        </thead>
        <tbody>
            @if ($r['konsumsi']['ada_pagi'])
            <tr>
                <td>Konsumsi pagi</td>
                <td class="angka">{{ $r['konsumsi']['total'] }}</td>
                <td class="angka">{{ $r['konsumsi']['pagi'] }}</td>
                <td class="angka">{{ $r['konsumsi']['belum_pagi'] }}</td>
                <td class="angka">{{ $bagi($r['konsumsi']['pagi'], $r['konsumsi']['total']) }}</td>
            </tr>
            @endif
            <tr>
                <td>{{ $r['konsumsi']['ada_pagi'] ? 'Konsumsi siang' : 'Konsumsi' }}</td>
                <td class="angka">{{ $r['konsumsi']['total'] }}</td>
                <td class="angka">{{ $r['konsumsi']['siang'] }}</td>
                <td class="angka">{{ $r['konsumsi']['belum_siang'] }}</td>
                <td class="angka">{{ $bagi($r['konsumsi']['siang'], $r['konsumsi']['total']) }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Kehadiran Wisudawan per Program Studi</h2>
    @if($r['prodi']->isEmpty())
        <p class="kosong">Belum ada wisudawan di acara ini.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Program studi</th>
                    <th>Jenjang</th>
                    <th class="angka">Wisudawan</th>
                    <th class="angka">Hadir</th>
                    <th class="angka">Belum hadir</th>
                    <th class="angka">Persentase hadir</th>
                </tr>
            </thead>
            <tbody>
                @foreach($r['prodi'] as $prodi)
                    <tr>
                        <td>{{ $prodi['program_studi'] }}</td>
                        <td>{{ $prodi['jenjang'] ?? '-' }}</td>
                        <td class="angka">{{ $prodi['total'] }}</td>
                        <td class="angka">{{ $prodi['hadir'] }}</td>
                        <td class="angka">{{ $prodi['belum'] }}</td>
                        <td class="angka">{{ $persen($prodi['persen']) }}</td>
                    </tr>
                @endforeach
                <tr class="jumlah">
                    <td colspan="2">Jumlah</td>
                    <td class="angka">{{ $wisudawan->count() }}</td>
                    <td class="angka">{{ $daftarHadir }}</td>
                    <td class="angka">{{ $wisudawan->count() - $daftarHadir }}</td>
                    <td class="angka">{{ $bagi($daftarHadir, $wisudawan->count()) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <h2>Daftar Tamu Undangan</h2>
    @if($tamu->isEmpty())
        <p class="kosong">Belum ada tamu undangan untuk acara ini.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th class="no">No</th>
                    <th>Nama</th>
                    <th>Jabatan / instansi</th>
                    <th>Kategori</th>
                    <th>Kursi</th>
                    <th>Kehadiran</th>
                </tr>
            </thead>
            <tbody>
                @foreach($tamu as $item)
                    <tr>
                        <td class="no">{{ $loop->iteration }}</td>
                        <td>{{ $item->nama }}</td>
                        <td>
                            {{ $item->jabatan ?? '-' }}
                            @if($item->instansi)<small>{{ $item->instansi }}</small>@endif
                        </td>
                        <td>{{ $item->kategori_label }}</td>
                        <td>{{ $item->kelas_kursi_label ?? '-' }}</td>
                        <td>
                            @if($item->sudahHadir())
                                <span class="hadir">Hadir</span> {{ $jam($item->hadir_at) }}
                            @else
                                <span class="belum">Belum hadir</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($denganDaftarWisudawan)
        <h2>Daftar Wisudawan</h2>
        @if($wisudawan->isEmpty())
            <p class="kosong">Belum ada wisudawan di acara ini.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th class="no">No</th>
                        <th>NPM</th>
                        <th>Nama</th>
                        <th>Program studi</th>
                        <th>Kehadiran</th>
                        <th>Konsumsi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($wisudawan as $mahasiswa)
                        <tr>
                            <td class="no">{{ $loop->iteration }}</td>
                            <td>{{ $mahasiswa->npm }}</td>
                            <td>{{ $mahasiswa->nama }}</td>
                            <td>{{ $mahasiswa->program_studi }}@if($mahasiswa->jenjang) ({{ $mahasiswa->jenjang }})@endif</td>
                            <td>
                                @if($mahasiswa->hadir_at)
                                    <span class="hadir">Hadir</span> {{ $jam($mahasiswa->hadir_at) }}
                                @else
                                    <span class="belum">Belum hadir</span>
                                @endif
                            </td>
                            <td>
                                @if($mahasiswa->konsumsi_pagi_at && $mahasiswa->konsumsi_siang_at)
                                    Pagi, siang
                                @elseif($mahasiswa->konsumsi_pagi_at)
                                    Pagi
                                @elseif($mahasiswa->konsumsi_siang_at)
                                    {{ $r['konsumsi']['ada_pagi'] ? 'Siang' : 'Sudah' }}
                                @else
                                    <span class="belum">Belum</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    <p class="cetak">
        Dicetak dari E-Wisuda Universitas Sangga Buana YPKP pada {{ now()->locale('id')->isoFormat('D MMMM YYYY') }} pukul {{ now()->format('H.i') }} WIB{{ $dicetakOleh ? ' oleh ' . $dicetakOleh : '' }}.
    </p>
</body>
</html>
