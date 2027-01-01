<?php

return [
    'kota' => 'Pekanbaru',
    'tagline' => 'Makan sehat, kalori terukur',

    // GANTI dengan data UMKM yang sebenarnya.
    'whatsapp' => env('SEHATKU_WHATSAPP', '6281234567890'),
    'rekening' => env('SEHATKU_REKENING', 'Bank (isi) 0000000000 a.n. (isi nama)'),
    'tentang' => 'Catering sehat harian di Pekanbaru dengan informasi kalori dan gizi di setiap menu.',
    'jam_operasional' => 'Setiap hari, 07.00 - 20.00 WIB',
    'maks_porsi_per_menu' => 20,
    'min_hari_sebelum_antar' => 1,
    'maks_hari_di_muka' => 30,
    'maks_bukti_kb' => 2048,
    'maks_foto_kb' => 2048,
    'maks_galeri' => 8,
    'menu_admin_per_halaman' => (int) env('SEHATKU_MENU_ADMIN_PER_HALAMAN', 10),
    'toleransi_kalori_persen' => 15,
    'pesanan_per_halaman' => (int) env('SEHATKU_PESANAN_PER_HALAMAN', 10),
];