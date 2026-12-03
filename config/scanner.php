<?php

/**
 * Aturan scanner hari-H.
 */
return [
    // Jeda minimal (menit) antara konsumsi pagi dan siang untuk satu wisudawan.
    // Mencegah dua jatah terpakai sekaligus ketika QR tertahan di depan kamera.
    'konsumsi_jeda_menit' => (int) env('KONSUMSI_JEDA_MENIT', 60),
];
