@component('layouts.guest')
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-800 rounded-3xl shadow-2xl p-8 sm:p-12 max-w-lg w-full text-center border border-gray-100 dark:border-slate-700 transition-colors duration-300">
            
            <!-- Icon -->
            <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-purple-100 dark:bg-purple-900/30 text-purple-500 mb-8 border-4 border-purple-50 dark:border-purple-800/30 animate-pulse">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            </div>
            
            <!-- Typography -->
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-4">Layanan Tidak Tersedia</h1>
            <p class="text-lg text-gray-500 dark:text-gray-400 mb-8">
                Sistem kami sedang dalam pemeliharaan rutin untuk meningkatkan layanan. Silakan kembali lagi nanti.
            </p>
            
            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <button onclick="window.history.back()" class="px-8 py-3 bg-primary-600 text-white font-bold rounded-full shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300" style="background-color: var(--primary-color)">
                    Kembali
                </button>
                <a href="{{ url('/') }}" class="px-8 py-3 bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-gray-200 font-bold rounded-full hover:bg-gray-200 dark:hover:bg-slate-600 transition-all duration-300">
                    Ke Beranda
                </a>
            </div>

            <!-- Footer indicator -->
            <div class="mt-10 pt-6 border-t border-gray-100 dark:border-slate-700">
                <p class="text-sm text-gray-400 dark:text-gray-500">
                    Kode Error: 503 Layanan Tidak Tersedia
                </p>
            </div>
        </div>
    </div>
@endcomponent