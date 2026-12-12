import './bootstrap';

import Alpine from 'alpinejs';

// Alpine dipakai untuk dropdown notifikasi, menu profil, dan panel filter.
// Tanpa ini semua atribut x-data / x-show / @click menjadi mati.
window.Alpine = Alpine;

Alpine.start();
