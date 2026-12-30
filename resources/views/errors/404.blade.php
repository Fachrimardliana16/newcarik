@component('layouts.guest')
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="ui-card w-full max-w-lg p-6 text-center sm:p-10">
            
            <!-- Icon -->
            <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-500 mb-8 border-4 border-blue-50 dark:border-blue-800/30 animate-pulse">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            
            <!-- Typography -->
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 mb-3">Halaman Tidak Ditemukan</h1>
            <p class="text-sm leading-relaxed text-slate-500 mb-7">
                Maaf, halaman yang Anda cari tidak dapat ditemukan, mungkin telah dipindahkan atau dihapus.
            </p>
            
            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <button onclick="window.history.back()" class="ui-btn ui-btn-primary" style="background-color: var(--primary-color)">
                    Kembali
                </button>
                <a href="{{ url('/') }}" class="ui-btn ui-btn-secondary">
                    Ke Beranda
                </a>
            </div>

            <!-- Footer indicator -->
            <div class="mt-8 border-t border-slate-100 pt-5">
                <p class="text-xs text-slate-400">
                    Kode Error: 404 Halaman Tidak Ditemukan
                </p>
            </div>
        </div>
    </div>
@endcomponent