<div x-data="{
        darkMode: false,
        init() {
            this.darkMode = document.documentElement.classList.contains('dark');
        },
        toggleTheme() {
            this.darkMode = !this.darkMode;
            if (this.darkMode) {
                document.documentElement.classList.add('dark');
                localStorage.theme = 'dark';
            } else {
                document.documentElement.classList.remove('dark');
                localStorage.theme = 'light';
            }
        }
    }" 
    class="min-h-[100dvh] bg-gray-50 dark:bg-slate-900 flex flex-col font-sans transition-colors duration-300">
    
    <!-- Navigation -->
    <nav class="bg-white dark:bg-slate-800 shadow-sm sticky top-0 z-50 flex-shrink-0 transition-colors duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <div class="flex items-center space-x-4">
                    @if($logoLight)
                        <img src="{{ asset('storage/' . $logoLight) }}" alt="Logo" class="h-10 sm:h-12 w-auto object-contain">
                    @else
                        <div class="h-10 w-10 rounded-lg flex items-center justify-center text-white font-bold" style="background-color: var(--primary-color, #1d4ed8)">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </div>
                    @endif
                    <div>
                        <span class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white tracking-tight block leading-none mb-1 transition-colors">{{ $companyName }}</span>
                        <p class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 font-medium italic m-0 transition-colors">Sistem Informasi Persuratan Digital</p>
                    </div>
                </div>
                <div class="flex items-center space-x-3">
                    <!-- Theme Toggle Button -->
                    <button @click="toggleTheme()" class="p-2 rounded-full bg-gray-100 dark:bg-slate-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-slate-600 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 dark:focus:ring-offset-slate-800" style="--tw-ring-color: var(--primary-color, #1d4ed8);">
                        <!-- Sun icon -->
                        <svg x-show="darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        <!-- Moon icon -->
                        <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                    </button>
                    
                    <a href="/app/login" class="inline-flex items-center justify-center px-4 py-2 sm:px-5 sm:py-2.5 text-sm font-bold text-white rounded-full transition-all duration-300 hover:shadow-lg hover:-translate-y-0.5 active:translate-y-0" style="background-color: var(--primary-color, #1d4ed8)">
                        Masuk
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-grow w-full py-8 sm:py-12 px-4 sm:px-6 lg:px-8 flex flex-col justify-center">
        <div class="max-w-3xl mx-auto w-full">
            
            <!-- Hero Title -->
            <div class="text-center mb-8 sm:mb-12">
                <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white sm:text-4xl leading-tight mb-3 sm:mb-4 transition-colors">
                    Layanan Persuratan <span style="color: var(--primary-color, #1d4ed8)">Digital</span>
                </h1>
                <p class="text-base sm:text-lg text-gray-500 dark:text-gray-400 px-2 sm:px-0 transition-colors">
                    Lacak status surat dan verifikasi keaslian dokumen resmi secara mudah, aman, dan real-time.
                </p>
            </div>

            <!-- Main Interactive Card -->
            <div class="bg-white dark:bg-slate-800 shadow-2xl rounded-3xl overflow-hidden border border-gray-100 dark:border-slate-700 relative transition-colors duration-300">
                
                @if($resultMasuk || $resultKeluar || $verificationResult)
                    <!-- RESULT VIEW -->
                    <div class="p-6 sm:p-10">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 sm:mb-8 pb-4 border-b border-gray-100 dark:border-slate-700 gap-4 transition-colors">
                            <h3 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white flex items-center transition-colors">
                                @if($verificationResult)
                                    <svg class="w-6 h-6 text-green-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                    Dokumen Terverifikasi
                                @else
                                    <svg class="w-6 h-6 mr-2 flex-shrink-0" style="color: var(--primary-color, #1d4ed8)" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                    Info {{ $resultMasuk ? 'Surat Masuk' : 'Surat Keluar' }}
                                @endif
                            </h3>
                            <button wire:click="$set('resultMasuk', null); $set('resultKeluar', null); $set('verificationResult', null)" class="inline-flex items-center justify-center px-4 py-2 text-sm font-bold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-slate-700 rounded-full hover:bg-gray-200 dark:hover:bg-slate-600 transition-colors w-full sm:w-auto">
                                &larr; Pencarian Baru
                            </button>
                        </div>

                        @if($resultMasuk)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div class="bg-gray-50 dark:bg-slate-700/50 rounded-2xl p-5 border border-gray-100 dark:border-slate-700 transition-colors">
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Nomor Surat</label>
                                    <p class="text-base font-bold text-gray-900 dark:text-white m-0 break-words">{{ $resultMasuk->nomor_surat }}</p>
                                </div>
                                <div class="bg-gray-50 dark:bg-slate-700/50 rounded-2xl p-5 border border-gray-100 dark:border-slate-700 transition-colors">
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Status</label>
                                    <p class="text-base font-bold m-0 break-words {{ ($resultMasuk->statusSurat?->nama === 'Signed' || $resultMasuk->status === 'Signed') ? 'text-green-600 dark:text-green-400' : 'text-gray-900 dark:text-white' }}" {{ (!($resultMasuk->statusSurat?->nama === 'Signed' || $resultMasuk->status === 'Signed')) ? 'style=color:var(--primary-color,#1d4ed8)' : '' }}>
                                        {{ $resultMasuk->statusSurat?->nama ?? $resultMasuk->status }}
                                    </p>
                                </div>
                                <div class="sm:col-span-2 bg-gray-50 dark:bg-slate-700/50 rounded-2xl p-5 border border-gray-100 dark:border-slate-700 transition-colors">
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Perihal</label>
                                    <p class="text-base font-medium text-gray-900 dark:text-white m-0 break-words">{{ $resultMasuk->perihal }}</p>
                                </div>
                            </div>
                        @elseif($resultKeluar)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div class="bg-gray-50 dark:bg-slate-700/50 rounded-2xl p-5 border border-gray-100 dark:border-slate-700 transition-colors">
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Nomor Surat</label>
                                    <p class="text-base font-bold text-gray-900 dark:text-white m-0 break-words">{{ $resultKeluar->nomor_surat }}</p>
                                </div>
                                <div class="bg-gray-50 dark:bg-slate-700/50 rounded-2xl p-5 border border-gray-100 dark:border-slate-700 transition-colors">
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Status</label>
                                    <p class="text-base font-bold m-0 break-words" style="color: var(--primary-color, #1d4ed8)">{{ $resultKeluar->status }}</p>
                                </div>
                                <div class="sm:col-span-2 bg-gray-50 dark:bg-slate-700/50 rounded-2xl p-5 border border-gray-100 dark:border-slate-700 transition-colors">
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Perihal</label>
                                    <p class="text-base font-medium text-gray-900 dark:text-white m-0 break-words">{{ $resultKeluar->perihal }}</p>
                                </div>
                            </div>
                        @elseif($verificationResult)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div class="bg-gray-50 dark:bg-slate-700/50 rounded-2xl p-5 border border-gray-100 dark:border-slate-700 transition-colors">
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Nomor Surat</label>
                                    <p class="text-base font-bold text-gray-900 dark:text-white m-0 break-words">{{ $verificationResult->nomor_surat }}</p>
                                </div>
                                <div class="bg-gray-50 dark:bg-slate-700/50 rounded-2xl p-5 border border-gray-100 dark:border-slate-700 transition-colors">
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Tanggal</label>
                                    <p class="text-base font-bold text-gray-900 dark:text-white m-0 break-words">{{ $verificationResult->tanggal_surat->format('d M Y') }}</p>
                                </div>
                                <div class="sm:col-span-2 bg-gray-50 dark:bg-slate-700/50 rounded-2xl p-5 border border-gray-100 dark:border-slate-700 transition-colors">
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Penandatangan</label>
                                    <p class="text-base font-bold text-gray-900 dark:text-white m-0 break-words">{{ $verificationResult->penandatangan?->name ?? '-' }}</p>
                                </div>
                                <div class="sm:col-span-2 bg-green-50 dark:bg-green-900/30 rounded-2xl p-5 border border-green-200 dark:border-green-800/50 flex items-start sm:items-center space-x-4 transition-colors">
                                    <div class="bg-green-100 dark:bg-green-800 p-2 rounded-full flex-shrink-0 mt-1 sm:mt-0 transition-colors">
                                        <svg class="w-6 h-6 text-green-600 dark:text-green-300" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-green-900 dark:text-green-300 mb-1 transition-colors">Tanda Tangan Elektronik Sah</p>
                                        <p class="text-xs text-green-700 dark:text-green-400 m-0 transition-colors">Dokumen telah ditandatangani pada {{ $verificationResult->signed_at?->format('d M Y H:i') ?? '-' }}</p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                @else
                    <!-- FORMS VIEW -->
                    <!-- Tabs Header -->
                    <div class="flex border-b border-gray-100 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 transition-colors">
                        <button wire:click="setActiveTab('tracking')" class="flex-1 py-4 sm:py-5 px-4 text-sm font-bold transition-all focus:outline-none {{ $activeTab === 'tracking' ? 'bg-white dark:bg-slate-800 shadow-[0_-2px_0_0_currentColor_inset] text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-white dark:hover:bg-slate-700/50' }}" {!! $activeTab === 'tracking' ? 'style="box-shadow: inset 0 -3px 0 0 var(--primary-color, #1d4ed8); color: var(--primary-color, #1d4ed8)"' : '' !!}>
                            Lacak Dokumen
                        </button>
                        <button wire:click="setActiveTab('verification')" class="flex-1 py-4 sm:py-5 px-4 text-sm font-bold transition-all focus:outline-none {{ $activeTab === 'verification' ? 'bg-white dark:bg-slate-800 shadow-[0_-2px_0_0_currentColor_inset] text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-white dark:hover:bg-slate-700/50' }}" {!! $activeTab === 'verification' ? 'style="box-shadow: inset 0 -3px 0 0 var(--primary-color, #1d4ed8); color: var(--primary-color, #1d4ed8)"' : '' !!}>
                            Verifikasi QR
                        </button>
                    </div>

                    <div class="p-6 sm:p-10 bg-white dark:bg-slate-800 transition-colors duration-300">
                        @if($activeTab === 'tracking')
                            <form wire:submit.prevent="performSearch" class="space-y-6 sm:space-y-8">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-3 transition-colors">Nomor Surat / Agenda</label>
                                    <input wire:model.defer="search" type="text" 
                                        class="block w-full px-5 py-4 text-base text-gray-900 dark:text-white bg-white dark:bg-slate-900 border border-gray-300 dark:border-slate-600 rounded-2xl focus:ring-2 focus:border-transparent transition-all shadow-sm focus:outline-none" style="--tw-ring-color: var(--primary-color, #1d4ed8);"
                                        placeholder="Contoh: 001/EXT/2026">
                                </div>
                                <button type="submit" wire:loading.attr="disabled" class="w-full flex justify-center py-4 px-8 border border-transparent rounded-full shadow-lg text-base sm:text-lg font-black text-white hover:opacity-90 focus:outline-none focus:ring-4 focus:ring-offset-2 dark:focus:ring-offset-slate-800 transition-all duration-300 transform hover:scale-[1.02] active:scale-95 disabled:opacity-50" style="background-color: var(--primary-color, #1d4ed8); --tw-ring-color: var(--primary-color, #1d4ed8);">
                                    <span wire:loading.remove wire:target="performSearch">Lacak Sekarang</span>
                                    <span wire:loading wire:target="performSearch">Mencari...</span>
                                </button>
                                
                                @if (session()->has('error'))
                                    <div class="mt-4 p-4 bg-red-50 dark:bg-red-900/30 border-l-4 border-red-400 rounded-r-2xl shadow-sm transition-colors">
                                        <div class="flex items-center">
                                            <svg class="h-5 w-5 text-red-400 dark:text-red-500 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                            <p class="text-sm font-bold text-red-800 dark:text-red-200 m-0">{{ session('error') }}</p>
                                        </div>
                                    </div>
                                @endif
                            </form>
                        @elseif($activeTab === 'verification')
                            <!-- Direct QR Camera -->
                            <div x-data="{
                                scanner: null,
                                init() {
                                    if (typeof Html5Qrcode === 'undefined') {
                                        // Wait for script to load
                                        setTimeout(() => this.init(), 500);
                                        return;
                                    }
                                    this.startScanner();
                                },
                                startScanner() {
                                    if (!this.scanner) {
                                        this.scanner = new Html5Qrcode('qr-reader-direct');
                                        this.scanner.start(
                                            { facingMode: 'environment' }, 
                                            { fps: 10, qrbox: { width: 250, height: 250 } }, 
                                            (decodedText) => {
                                                this.stopScanner();
                                                @this.set('verificationCode', decodedText);
                                                @this.call('verifyDocument');
                                            }
                                        ).catch(err => console.error('Error starting scanner:', err));
                                    }
                                },
                                stopScanner() {
                                    if (this.scanner) {
                                        this.scanner.stop().then(() => {
                                            this.scanner.clear();
                                            this.scanner = null;
                                        }).catch(e => console.error(e));
                                    }
                                }
                            }" x-init="init()" x-on:livewire:navigating.window="stopScanner()" class="space-y-6 sm:space-y-8">
                                
                                <div class="text-center">
                                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Pindai QR Code Dokumen</h3>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Arahkan kamera ke QR Code yang terdapat pada surat fisik Anda.</p>
                                </div>

                                <div class="w-full max-w-md mx-auto">
                                    <div wire:ignore id="qr-reader-direct" class="w-full bg-black min-h-[300px] flex items-center justify-center rounded-3xl overflow-hidden shadow-inner border-4 border-gray-100 dark:border-slate-700"></div>
                                </div>

                                <!-- Hidden input just in case Livewire needs it internally, though @this.set is used -->
                                <input type="hidden" wire:model.defer="verificationCode" id="verificationCode">

                                @if (session()->has('verification_error'))
                                    <div class="mt-4 p-4 bg-red-50 dark:bg-red-900/30 border-l-4 border-red-400 rounded-r-2xl shadow-sm transition-colors">
                                        <div class="flex items-center">
                                            <svg class="h-5 w-5 text-red-400 dark:text-red-500 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                            <p class="text-sm font-bold text-red-800 dark:text-red-200 m-0">{{ session('verification_error') }}</p>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Quick Link / Ext -->
            <div class="mt-8 text-center px-4 flex flex-col sm:flex-row justify-center gap-4">
                <a href="{{ route('public.surat-masuk') }}" class="group inline-flex items-center text-sm font-bold text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors bg-white dark:bg-slate-800 px-5 py-3 rounded-full shadow-sm border border-gray-100 dark:border-slate-700 hover:shadow-md">
                    <span class="mr-2" style="color: var(--primary-color, #1d4ed8)">+</span> Input Surat Masuk Eksternal
                    <svg class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </a>
                <a href="{{ route('public.buku-tamu') }}" class="group inline-flex items-center text-sm font-bold text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors bg-white dark:bg-slate-800 px-5 py-3 rounded-full shadow-sm border border-gray-100 dark:border-slate-700 hover:shadow-md">
                    <span class="mr-2" style="color: var(--primary-color, #1d4ed8)">📖</span> Isi Buku Tamu
                    <svg class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </a>
            </div>
            
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white dark:bg-slate-800 border-t border-gray-100 dark:border-slate-700 py-6 sm:py-8 flex-shrink-0 mt-auto transition-colors duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="text-xs sm:text-sm font-medium text-gray-400 dark:text-gray-500 m-0 transition-colors">
                &copy; {{ date('Y') }} {{ $companyName }}. Hak Cipta Dilindungi.
            </p>
            <div class="text-xs sm:text-sm font-medium text-gray-400 dark:text-gray-500 flex items-center justify-center transition-colors">
                Powered by <strong class="text-gray-700 dark:text-gray-300 ml-1">CARIK<span style="color: var(--primary-color, #1d4ed8)">APP</span></strong>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
</div>
