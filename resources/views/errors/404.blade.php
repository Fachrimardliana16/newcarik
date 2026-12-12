@component('layouts.guest')
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-800 rounded-3xl shadow-2xl p-8 sm:p-12 max-w-lg w-full text-center border border-gray-100 dark:border-slate-700 transition-colors duration-300">
            
            <!-- Icon -->
            <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-500 mb-8 border-4 border-blue-50 dark:border-blue-800/30 animate-pulse">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            
            <!-- Typography -->
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-4">Halaman Tidak Ditemukan</h1>
            <p class="text-lg text-gray-500 dark:text-gray-400 mb-8">
                Maaf, halaman yang Anda cari tidak dapat ditemukan, mungkin telah dipindahkan atau dihapus.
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
                    Kode Error: 404 Halaman Tidak Ditemukan
                </p>
            </div>
        </div>
    </div>
@endcomponent