<div class="min-h-screen bg-gray-50 dark:bg-slate-900 flex flex-col transition-colors duration-300">
    <!-- Navigation -->
    <nav class="bg-white dark:bg-slate-800 shadow-sm sticky top-0 z-50 transition-colors duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-20">
                <div class="flex items-center space-x-4">
                    <a href="{{ url('/') }}" class="flex items-center space-x-4">
                        @if($logoLight)
                            <img src="{{ asset('storage/' . $logoLight) }}" alt="Logo" class="h-12 w-auto">
                        @else
                            <div class="h-10 w-10 bg-primary-600 rounded-lg flex items-center justify-center text-white font-bold" style="background-color: {{ $primaryColor ?? '#1d4ed8' }}">C</div>
                        @endif
                        <div>
                            <span class="text-xl font-bold text-gray-900 dark:text-white tracking-tight transition-colors">{{ $companyName }}</span>
                            <p class="text-xs text-gray-500 dark:text-gray-400 font-medium italic transition-colors">Buku Tamu Digital</p>
                        </div>
                    </a>
                </div>
                <div class="flex items-center">
                    <a href="{{ url('/') }}" class="group text-sm font-semibold text-gray-500 dark:text-gray-400 hover:text-primary-600 dark:hover:text-white transition-all duration-300 flex items-center" style="--hover-color: {{ $primaryColor ?? '#1d4ed8' }}">
                        <span class="mr-2 group-hover:-translate-x-1 transition-transform">&larr;</span> Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl mx-auto">
            <div class="text-center mb-12">
                <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white sm:text-4xl transition-colors">
                    Isi <span style="color: {{ $primaryColor ?? '#1d4ed8' }}">Buku Tamu</span>
                </h1>
                <p class="mt-4 text-lg text-gray-500 dark:text-gray-400 transition-colors">
                    Selamat datang! Silakan lengkapi data kunjungan Anda.
                </p>
            </div>

            @if($isSubmitted)
                <div class="p-10 text-center bg-white dark:bg-slate-800 rounded-3xl shadow-2xl border border-gray-100 dark:border-slate-700 mx-auto transition-colors duration-300">
                    <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-green-100 dark:bg-green-900/30 text-green-500 mb-6 border-4 border-green-50 dark:border-green-800/30">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-3">Terima Kasih!</h3>
                    <p class="text-gray-500 dark:text-gray-400 mb-8 text-lg">
                        Data Anda telah berhasil dicatat. Kami telah memberi notifikasi kepada pegawai yang bersangkutan. Silakan tunggu sebentar.
                    </p>
                    <button wire:click="isiLagi" class="px-8 py-3 bg-primary-600 text-white font-bold rounded-full shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300" style="background-color: {{ $primaryColor ?? '#1d4ed8' }}">
                        Isi Tamu Lain
                    </button>
                </div>
            @else
                <div class="bg-white dark:bg-slate-800 shadow-2xl rounded-3xl overflow-hidden border border-gray-100 dark:border-slate-700 transition-colors duration-300 p-8 sm:p-10">
                    <form wire:submit="submit">
                        <div class="grid gap-5 text-left">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                                <input type="text" wire:model="nama_lengkap" class="w-full rounded-2xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-4 py-3 min-h-11 text-sm" />
                                @error('nama_lengkap') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Instansi Asal</label>
                                <input type="text" wire:model="instansi_asal" class="w-full rounded-2xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-4 py-3 min-h-11 text-sm" />
                                @error('instansi_asal') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Nomor HP</label>
                                <input type="tel" wire:model="no_hp" class="w-full rounded-2xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-4 py-3 min-h-11 text-sm" />
                                @error('no_hp') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Pegawai / Bagian yang Dituju <span class="text-red-500">*</span></label>
                                <input type="text" wire:model="nama_tujuan" placeholder="Contoh: Bapak Budi / Bagian Keuangan" class="w-full rounded-2xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-4 py-3 min-h-11 text-sm" />
                                @error('nama_tujuan') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Keperluan <span class="text-red-500">*</span></label>
                                <textarea wire:model="keperluan" rows="4" class="w-full rounded-2xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-700 px-4 py-3 text-sm"></textarea>
                                @error('keperluan') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="mt-10 text-right">
                            <button type="submit" class="w-full flex justify-center py-5 px-10 border border-transparent rounded-full shadow-2xl text-lg font-black text-white hover:opacity-90 focus:outline-none focus:ring-4 focus:ring-offset-2 dark:focus:ring-offset-slate-800 transition-all duration-300 transform hover:scale-[1.02] active:scale-95 disabled:opacity-50" style="background-color: {{ $primaryColor ?? '#1d4ed8' }}">
                                <span wire:loading.remove wire:target="submit">Kirim Data Kunjungan</span>
                                <span wire:loading wire:target="submit">Memproses...</span>
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white dark:bg-slate-800 border-t border-gray-100 dark:border-slate-700 py-8 transition-colors duration-300">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-sm font-medium text-gray-400 dark:text-gray-500">
                &copy; {{ date('Y') }} {{ $companyName }}. Hak Cipta Dilindungi.
            </p>
        </div>
    </footer>
</div>
