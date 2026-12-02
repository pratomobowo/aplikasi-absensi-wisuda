<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Undangan {{ $event->name }} - {{ $tamu->nama }}</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1f2937; font-size: 12pt; line-height: 1.5;
        }
        .page { width: 210mm; min-height: 297mm; padding: 16mm 18mm; }
        .header { background: #B43237; color: #fff; border-radius: 10px; padding: 22px 26px; display: flex; align-items: center; gap: 22px; }
        .header img { height: 90px; }
        .header .label { font-size: 10pt; letter-spacing: 2px; text-transform: uppercase; color: #fecaca; }
        .header h1 { font-size: 19pt; font-weight: 600; margin: 4px 0; }
        .header .date { font-size: 11pt; color: #fee2e2; }
        .to { margin-top: 26px; }
        .to .yth { color: #6b7280; font-size: 11pt; }
        .to .nama { font-size: 20pt; font-weight: 600; color: #111827; }
        .to .sub { font-size: 12pt; color: #374151; }
        .body { margin-top: 20px; text-align: justify; }
        .grid { display: flex; gap: 18px; margin-top: 24px; }
        .box { flex: 1; border: 1px solid #e5e7eb; border-radius: 10px; padding: 18px 20px; }
        .box h2 { font-size: 12pt; color: #B43237; font-weight: 600; margin-bottom: 12px; }
        .row { margin-bottom: 10px; }
        .row .k { font-size: 8.5pt; text-transform: uppercase; letter-spacing: 1px; color: #6b7280; }
        .row .v { font-size: 12pt; font-weight: 600; color: #111827; }
        .row .v small { display: block; font-weight: 400; font-size: 10pt; color: #4b5563; }
        .qr { text-align: center; }
        .qr img { width: 56mm; height: 56mm; }
        .qr .cap { margin-top: 8px; background: #B43237; color: #fff; border-radius: 6px; padding: 6px 10px; font-size: 10.5pt; font-weight: 600; }
        .note { margin-top: 24px; background: #fffbeb; border-left: 4px solid #f59e0b; border-radius: 6px; padding: 14px 18px; font-size: 10.5pt; color: #78350f; }
        .note ul { margin-left: 18px; }
        .footer { margin-top: 28px; text-align: center; font-size: 9.5pt; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 12px; }
    </style>
</head>
<body>
    <div class="page">
        <div class="header">
            <img src="{{ public_path('logo-ewisuda-putih.png') }}" alt="Logo">
            <div>
                <div class="label">Undangan Resmi</div>
                <h1>{{ $event->name }}</h1>
                <div class="date">{{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</div>
            </div>
        </div>

        <div class="to">
            <div class="yth">Kepada Yth.</div>
            <div class="nama">{{ $tamu->nama }}</div>
            @if($tamu->jabatan)<div class="sub">{{ $tamu->jabatan }}</div>@endif
            @if($tamu->instansi)<div class="sub">{{ $tamu->instansi }}</div>@endif
        </div>

        <p class="body">
            Dengan hormat, Universitas Sangga Buana YPKP mengundang Bapak/Ibu untuk berkenan hadir pada
            <strong>{{ $event->name }}</strong> yang diselenggarakan pada waktu dan tempat sebagaimana
            tercantum di bawah ini. Kehadiran Bapak/Ibu merupakan kehormatan bagi kami.
        </p>

        <div class="grid">
            <div class="box">
                <h2>Waktu &amp; Tempat</h2>
                <div class="row">
                    <div class="k">Hari, Tanggal</div>
                    <div class="v">{{ $event->date->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</div>
                </div>
                <div class="row">
                    <div class="k">Waktu</div>
                    <div class="v">{{ \Carbon\Carbon::parse($event->time)->format('H:i') }} WIB</div>
                </div>
                <div class="row">
                    <div class="k">Lokasi</div>
                    <div class="v">
                        {{ $event->location_name }}
                        @if($event->location_address && $event->location_address !== $event->location_name)
                            <small>{{ $event->location_address }}</small>
                        @endif
                    </div>
                </div>
                <div class="row">
                    <div class="k">Kategori / Kursi</div>
                    <div class="v">{{ $tamu->kategori_label }} / {{ $tamu->nomor_kursi ?? 'Diarahkan panitia' }}</div>
                </div>
            </div>

            <div class="box qr">
                <h2>QR Code Kehadiran</h2>
                <img src="{{ $qrCode }}" alt="QR Code">
                <div class="cap">Berlaku untuk satu orang</div>
            </div>
        </div>

        <div class="note">
            <ul>
                <li>Tunjukkan QR Code ini kepada panitia di meja penerima tamu.</li>
                <li>Undangan bersifat pribadi dan QR Code hanya dapat digunakan satu kali.</li>
                <li>Mohon hadir sebelum acara dimulai.</li>
            </ul>
        </div>

        <div class="footer">Universitas Sangga Buana YPKP &middot; Sistem Absensi Wisuda Digital</div>
    </div>
</body>
</html>
