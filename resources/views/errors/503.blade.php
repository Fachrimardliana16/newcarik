@component('layouts.guest')
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="ui-card w-full max-w-lg p-6 text-center sm:p-10">
            
            <!-- Icon -->
            <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-purple-100 dark:bg-purple-900/30 text-purple-500 mb-8 border-4 border-purple-50 dark:border-purple-800/30 animate-pulse">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            </div>
            
            <!-- Typography -->
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 mb-3">Layanan Tidak Tersedia</h1>
            <p class="text-sm leading-relaxed text-slate-500 mb-7">
                Sistem kami sedang dalam pemeliharaan rutin untuk meningkatkan layanan. Silakan kembali lagi nanti.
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
                    Kode Error: 503 Layanan Tidak Tersedia
                </p>
            </div>
        </div>
    </div>
@endcomponent