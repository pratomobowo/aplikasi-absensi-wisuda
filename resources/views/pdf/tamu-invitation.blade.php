<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Undangan {{ $event->name }} - {{ $tamu->nama }}</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Liberation Sans', Helvetica, Arial, sans-serif;
            color: #1f1a17; font-size: 11pt; line-height: 1.6;
        }
        .serif { font-family: 'Noto Serif', 'Liberation Serif', 'Times New Roman', serif; }
        /* Tanpa min-height: tinggi tepat 297mm bisa membulat ke atas dan menambah halaman kosong. */
        .page { width: 210mm; padding: 12mm 22mm 0; }

        /* Kop: logo dipotong tepat pada isinya (file logo punya tepi kosong yang lebar). */
        .kop { background: #B43237; padding: 5mm 10mm; }
        .kop .logo { width: 78mm; aspect-ratio: 1748 / 452; margin: 0 auto; position: relative; overflow: hidden; }
        .kop .logo img { position: absolute; width: 124.26%; max-width: none; left: -11.61%; top: -29.42%; }

        .judul { text-align: center; margin-top: 7mm; }
        .judul .label { font-size: 9pt; font-weight: 500; letter-spacing: 3.2pt; text-transform: uppercase; color: #B43237; }
        .judul h1 { font-size: 22pt; font-weight: 600; line-height: 1.25; margin-top: 3mm; }
        .judul .tanggal { color: #6b635a; margin-top: 1.5mm; }
        .judul .aksen { width: 15mm; height: 0.6mm; background: #b8923a; margin: 5mm auto 0; }

        .kepada { margin-top: 6mm; }
        .kepada .yth { color: #6b635a; font-size: 10.5pt; }
        .kepada .nama { font-size: 18pt; font-weight: 600; line-height: 1.3; }
        .kepada .instansi { color: #6b635a; }

        .pengantar { margin-top: 6mm; }
        .pengantar-isi { margin-top: 3mm; text-align: justify; }
        .pengantar-isi strong { font-weight: 600; }

        .dua-kolom { display: flex; align-items: flex-start; gap: 10mm; margin-top: 7mm; }
        .rincian { flex: 1; border-top: 0.3mm solid #e4dfd6; }
        .rincian div { display: flex; gap: 5mm; padding: 2.8mm 0; border-bottom: 0.3mm solid #e4dfd6; }
        .rincian dt { width: 30mm; flex: none; color: #6b635a; font-size: 10pt; }
        .rincian dd { font-weight: 500; }
        .rincian dd small { display: block; font-weight: 400; font-size: 10pt; color: #6b635a; }

        /* Blok QR kehadiran: kotak bergaris dengan label merah (tetap seperti desain awal). */
        .kehadiran { width: 68mm; flex: none; border: 1px solid #e5e7eb; border-radius: 10px; padding: 14px 18px; text-align: center; }
        .kehadiran h2 { font-size: 12pt; font-weight: 600; color: #B43237; margin-bottom: 10px; }
        .kehadiran img { width: 50mm; height: 50mm; }
        .kehadiran .cap { margin-top: 8px; background: #B43237; color: #fff; border-radius: 6px; padding: 6px 10px; font-size: 10.5pt; font-weight: 600; }

        .catatan { margin-top: 6mm; padding-top: 4mm; border-top: 0.3mm solid #e4dfd6; font-size: 9.5pt; color: #6b635a; }
        .catatan p { color: #1f1a17; font-weight: 500; margin-bottom: 1mm; }
        .catatan ul { padding-left: 5mm; }

        .kaki { margin-top: 6mm; text-align: center; font-size: 9pt; color: #6b635a; }
    </style>
</head>
<body>
    <div class="page">
        <div class="kop">
            <div class="logo">
                <img src="{{ public_path('logo-ewisuda-putih.png') }}" alt="Logo">
            </div>
        </div>

        <div class="judul">
            <div class="label">Undangan Resmi</div>
            <h1 class="serif">{{ $event->name }}</h1>
            <div class="tanggal">{{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</div>
            <div class="aksen"></div>
        </div>

        <div class="kepada">
            <div class="yth">Kepada Yth.</div>
            <div class="nama serif">{{ $tamu->nama }}</div>
            @if($tamu->jabatan)<div>{{ $tamu->jabatan }}</div>@endif
            @if($tamu->instansi)<div class="instansi">{{ $tamu->instansi }}</div>@endif
        </div>

        <p class="pengantar">Dengan hormat,</p>
        <p class="pengantar-isi">
            Melalui surat ini Universitas Sangga Buana YPKP mengundang Bapak/Ibu untuk berkenan hadir pada
            <strong>{{ $event->name }}</strong> yang diselenggarakan pada waktu dan tempat sebagaimana
            tercantum di bawah ini. Kehadiran Bapak/Ibu merupakan kehormatan bagi kami.
        </p>

        <div class="dua-kolom">
            <dl class="rincian">
                <div>
                    <dt>Hari, tanggal</dt>
                    <dd>{{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</dd>
                </div>
                <div>
                    <dt>Waktu</dt>
                    <dd>{{ \Carbon\Carbon::parse($event->time)->format('H.i') }} WIB</dd>
                </div>
                <div>
                    <dt>Tempat</dt>
                    <dd>
                        {{ $event->location_name }}
                        @if($event->location_address && $event->location_address !== $event->location_name)
                            <small>{{ $event->location_address }}</small>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Kategori</dt>
                    <dd>{{ $tamu->kategori_label }}</dd>
                </div>
                <div>
                    <dt>Nomor kursi</dt>
                    <dd>{{ $tamu->nomor_kursi ?? 'Diarahkan panitia' }}</dd>
                </div>
            </dl>

            <div class="kehadiran">
                <h2>QR Code Kehadiran</h2>
                <img src="{{ $qrCode }}" alt="QR Code">
                <div class="cap">Berlaku untuk satu orang</div>
            </div>
        </div>

        <div class="catatan">
            <p>Catatan</p>
            <ul>
                <li>Tunjukkan QR Code ini kepada panitia di meja penerima tamu.</li>
                <li>Undangan bersifat pribadi; mohon tidak diteruskan kepada pihak lain.</li>
                <li>Mohon hadir sebelum acara dimulai.</li>
            </ul>
        </div>

        <div class="kaki">Universitas Sangga Buana YPKP &middot; E-Wisuda</div>
    </div>
</body>
</html>
