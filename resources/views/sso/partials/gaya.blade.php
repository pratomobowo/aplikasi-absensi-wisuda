{{-- Gaya halaman SSO (pilih peran, ditolak). CSS sendiri supaya tidak bergantung pada build Tailwind. --}}
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
        font-family: 'Poppins', 'Segoe UI', Helvetica, Arial, sans-serif;
        background: #f4f1ea; color: #1f1a17; line-height: 1.6;
        min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 16px;
    }
    .kartu { width: 100%; max-width: 460px; background: #fff; border: 1px solid #e4dfd6; border-radius: 14px; overflow: hidden; }
    .kop { background: #B43237; padding: 18px 24px; text-align: center; }
    .kop img { height: 44px; width: auto; }
    .isi { padding: 28px 28px 30px; }
    h1 { font-size: 20px; font-weight: 600; line-height: 1.3; }
    p { font-size: 14px; color: #6b635a; margin-top: 10px; }
    dl { margin-top: 18px; border-top: 1px solid #e4dfd6; }
    dl div { display: flex; justify-content: space-between; gap: 16px; padding: 9px 0; border-bottom: 1px solid #e4dfd6; font-size: 14px; }
    dt { color: #6b635a; }
    dd { font-weight: 500; text-align: right; overflow-wrap: anywhere; }
    .aksi { margin-top: 22px; display: flex; flex-direction: column; gap: 10px; }
    .tombol {
        display: block; width: 100%; padding: 12px 16px; border-radius: 9px; border: 1px solid #B43237;
        background: #B43237; color: #fff; font: inherit; font-size: 14px; font-weight: 600; text-align: center;
        text-decoration: none; cursor: pointer;
    }
    .tombol:hover { background: #932429; border-color: #932429; }
    .tombol.garis { background: #fff; color: #1f1a17; border-color: #cfc8bb; }
    .tombol.garis:hover { background: #f4f1ea; }
    .tombol small { display: block; font-weight: 400; font-size: 12px; opacity: .85; }
    .kaki { font-size: 12px; color: #6b635a; text-align: center; margin-top: 18px; }
</style>
