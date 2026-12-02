{{-- Gaya bersama PDF undangan tamu dan undangan wisudawan. --}}
<style>
        @page { size: A4; margin: 0; }
        /* Warna latar (kop merah, bingkai QR) ikut tercetak; tanpa ini Chrome membuangnya saat membuat PDF. */
        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body {
            font-family: 'Liberation Sans', Helvetica, Arial, sans-serif;
            color: #1f1a17; font-size: 11pt; line-height: 1.5;
        }
        .serif { font-family: 'Noto Serif', 'Liberation Serif', 'Times New Roman', serif; }
        /* Tanpa min-height: tinggi tepat 297mm bisa membulat ke atas dan menambah halaman kosong. */
        .page { width: 210mm; padding: 10mm 22mm 0; }

        /* Kop: logo dipotong tepat pada isinya (file logo punya tepi kosong yang lebar). */
        .kop { background: #B43237; padding: 5mm 10mm; }
        .kop .logo { width: 70mm; aspect-ratio: 1748 / 452; margin: 0 auto; position: relative; overflow: hidden; }
        .kop .logo img { position: absolute; width: 124.26%; max-width: none; left: -11.61%; top: -29.42%; }

        .judul { text-align: center; margin-top: 6mm; }
        .judul .label { font-size: 9pt; font-weight: 500; letter-spacing: 3.2pt; text-transform: uppercase; color: #B43237; }
        .judul h1 { font-size: 22pt; font-weight: 600; line-height: 1.25; margin-top: 3mm; }
        .judul .tanggal { color: #6b635a; margin-top: 1.5mm; }
        .judul .aksen { width: 15mm; height: 0.6mm; background: #b8923a; margin: 5mm auto 0; }

        .kepada { margin-top: 5mm; }
        .kepada .yth { color: #6b635a; font-size: 10.5pt; }
        .kepada .nama { font-size: 18pt; font-weight: 600; line-height: 1.3; }
        .kepada .instansi { color: #6b635a; }

        /* Undangan wisudawan: foto di kanan nama. */
        .kepada.berfoto { display: flex; align-items: flex-start; gap: 6mm; }
        .kepada.berfoto > div { flex: 1; }
        /* Bingkai foto: garis emas tipis dan tepi putih. */
        .kepada .foto { width: 25mm; height: 30.5mm; object-fit: cover; flex: none; padding: 1.2mm; background: #fff; border: 0.3mm solid #b8923a; border-radius: 0.8mm; box-shadow: 0 0.8mm 2.4mm -0.6mm rgba(31, 26, 23, .25); }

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
        .kehadiran { width: 66mm; flex: none; border: 1px solid #e5e7eb; border-radius: 10px; padding: 14px 18px; text-align: center; }
        .kehadiran h2 { font-size: 11.5pt; font-weight: 600; color: #B43237; margin-bottom: 10px; white-space: nowrap; }
        .kehadiran img { width: 46mm; height: 46mm; }
        .kehadiran .cap { margin-top: 8px; background: #B43237; color: #fff; border-radius: 6px; padding: 6px 10px; font-size: 10.5pt; font-weight: 600; }

        .catatan { margin-top: 5mm; padding-top: 3.5mm; border-top: 0.3mm solid #e4dfd6; font-size: 9.5pt; color: #6b635a; }
        .catatan p { color: #1f1a17; font-weight: 500; margin-bottom: 1mm; }
        .catatan ul { padding-left: 5mm; }

        .kaki { margin-top: 5mm; text-align: center; font-size: 9pt; color: #6b635a; }
</style>
