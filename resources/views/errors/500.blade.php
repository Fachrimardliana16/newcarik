@component('layouts.guest')
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-800 rounded-3xl shadow-2xl p-8 sm:p-12 max-w-lg w-full text-center border border-gray-100 dark:border-slate-700 transition-colors duration-300">
            
            <!-- Icon -->
            <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-red-100 dark:bg-red-900/30 text-red-500 mb-8 border-4 border-red-50 dark:border-red-800/30 animate-pulse">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            
            <!-- Typography -->
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-4">Kesalahan Sistem</h1>
            <p class="text-lg text-gray-500 dark:text-gray-400 mb-8">
                Maaf, terjadi kesalahan internal pada server kami. Tim teknis sedang menangani masalah ini.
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
                    Kode Error: 500 Kesalahan Sistem
                </p>
            </div>
        </div>
    </div>
@endcomponent