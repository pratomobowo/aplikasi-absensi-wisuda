<?php

/**
 * Aturan scanner hari-H.
 */
return [
    // Jeda minimal (menit) antara konsumsi pagi dan siang untuk satu wisudawan.
    // Mencegah dua jatah terpakai sekaligus ketika QR tertahan di depan kamera.
    'konsumsi_jeda_menit' => (int) env('KONSUMSI_JEDA_MENIT', 60),

    // Ada jatah konsumsi pagi? Mati = hanya satu jatah (siang), dicatat di kolom konsumsi_siang_*.
    // Wisuda XXIII Gelombang II (13 Desember 2026) hanya memberi konsumsi siang.
    'konsumsi_pagi' => (bool) env('KONSUMSI_PAGI', false),
];
