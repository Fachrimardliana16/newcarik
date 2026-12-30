@component('layouts.guest')
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="ui-card w-full max-w-lg p-6 text-center sm:p-10">
            
            <!-- Icon -->
            <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-orange-100 dark:bg-orange-900/30 text-orange-500 mb-8 border-4 border-orange-50 dark:border-orange-800/30 animate-pulse">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            
            <!-- Typography -->
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 mb-3">Sesi Telah Berakhir</h1>
            <p class="text-sm leading-relaxed text-slate-500 mb-7">
                Maaf, halaman ini telah kadaluarsa karena sudah terlalu lama tidak ada aktivitas (Error 419). Jangan khawatir, Anda hanya perlu memuat ulang halaman.
            </p>
            
            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <button onclick="window.location.reload()" class="ui-btn ui-btn-primary" style="background-color: var(--primary-color)">
                    Muat Ulang Halaman
                </button>
                <a href="{{ url('/') }}" class="ui-btn ui-btn-secondary">
                    Ke Beranda
                </a>
            </div>

            <!-- Footer indicator -->
            <div class="mt-8 border-t border-slate-100 pt-5">
                <p class="text-xs text-slate-400">
                    Kode Error: 419 Page Expired
                </p>
            </div>
        </div>
    </div>
@endcomponent
