@component('layouts.guest')
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="ui-card w-full max-w-lg p-6 text-center sm:p-10">
            
            <!-- Icon -->
            <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-red-100 dark:bg-red-900/30 text-red-500 mb-8 border-4 border-red-50 dark:border-red-800/30 animate-pulse">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            </div>
            
            <!-- Typography -->
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 mb-3">Akses Ditolak</h1>
            <p class="text-sm leading-relaxed text-slate-500 mb-7">
                Anda tidak memiliki otorisasi (belum login) untuk mengakses halaman ini. Silakan login terlebih dahulu.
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
                    Kode Error: 401 Akses Ditolak
                </p>
            </div>
        </div>
    </div>
@endcomponent