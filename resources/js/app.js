import './bootstrap';

import Alpine from 'alpinejs';

// Livewire 4 sudah membawa dan menjalankan Alpine sendiri lewat @livewireScripts.
// Menjalankan salinan Alpine kedua kalinya merusak inisialisasi wire:click dan
// x-data (mis. tab "Verifikasi QR" di beranda tidak bisa dibuka). Jadi Alpine
// milik bundle ini hanya dipakai pada halaman yang tidak memuat Livewire
// (login, panel, halaman publik statis).
function startAlpine() {
    if (window.Alpine) {
        return;
    }

    window.Alpine = Alpine;
    Alpine.start();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startAlpine);
} else {
    startAlpine();
}
