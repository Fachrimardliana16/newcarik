<div class="min-h-dvh bg-[#F4F6FB] font-sans text-slate-900">
    {{-- Navigasi --}}
    <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-[#F4F6FB]/95 backdrop-blur">
        <div class="mx-auto flex h-16 w-full max-w-5xl items-center justify-between gap-3 px-4 sm:px-6">
            <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5">
                @if($logoLight)
                    <img src="{{ $logoLight }}" alt="Logo" class="h-9 w-auto max-w-[72px] object-contain">
                @else
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-[#1E40AF] text-sm font-black text-white">C</span>
                @endif
                <span class="min-w-0">
                    <span class="block truncate text-[13px] font-bold leading-tight">{{ $companyName }}</span>
                    <span class="block text-[10px] text-slate-500">Sistem Persuratan Digital</span>
                </span>
            </a>
            <a href="{{ route('login') }}" class="ui-btn ui-btn-primary ui-btn-sm">Masuk</a>
        </div>
    </header>

    <main class="mx-auto w-full max-w-4xl px-4 pb-12 pt-8 sm:px-6 sm:pt-12">
        <div class="mx-auto max-w-2xl text-center">
            <h1 class="text-[26px] font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl">
                Lacak surat &amp; verifikasi dokumen resmi
            </h1>
            <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-slate-500 sm:text-[15px]">
                Pantau status surat dengan nomor surat atau agenda, dan periksa keaslian tanda tangan elektronik melalui kode QR.
            </p>
        </div>

        <div class="mx-auto mt-7 max-w-2xl">
            @if($resultMasuk || $resultKeluar || $verificationResult)
                {{-- HASIL --}}
                <section class="ui-card overflow-hidden">
                    <div class="ui-card-head">
                        <div class="flex min-w-0 items-center gap-2.5">
                            @if($verificationResult)
                                @if($verificationValid)
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-600">
                                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                    </span>
                                    <h2 class="truncate text-sm font-bold text-slate-900">Dokumen Terverifikasi</h2>
                                @else
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-rose-50 text-rose-600">
                                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                    </span>
                                    <h2 class="truncate text-sm font-bold text-slate-900">Dokumen Tidak Valid</h2>
                                @endif
                            @else
                                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-blue-50 text-[#1E40AF]">
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                                </span>
                                <h2 class="truncate text-sm font-bold text-slate-900">Info {{ $resultMasuk ? 'Surat Masuk' : 'Surat Keluar' }}</h2>
                            @endif
                        </div>
                        <button type="button" wire:click="$set('resultMasuk', null); $set('resultKeluar', null); $set('verificationResult', null); $set('verificationValid', false)"
                                class="ui-btn ui-btn-secondary ui-btn-sm">Pencarian baru</button>
                    </div>

                    <div class="p-4 sm:p-6">
                        @if($resultMasuk)
                            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="rounded-xl bg-slate-50 p-3.5">
                                    <dt class="text-[11px] font-medium text-slate-500">Nomor surat</dt>
                                    <dd class="mt-0.5 break-words text-sm font-bold text-slate-900">{{ $resultMasuk->nomor_surat }}</dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3.5">
                                    <dt class="text-[11px] font-medium text-slate-500">Status</dt>
                                    <dd class="mt-0.5"><span class="ui-badge ui-badge-info">{{ $resultMasuk->statusSurat?->nama ?? $resultMasuk->status }}</span></dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3.5 sm:col-span-2">
                                    <dt class="text-[11px] font-medium text-slate-500">Perihal</dt>
                                    <dd class="mt-0.5 break-words text-sm font-semibold text-slate-800">{{ $resultMasuk->perihal }}</dd>
                                </div>
                            </dl>
                        @elseif($resultKeluar)
                            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="rounded-xl bg-slate-50 p-3.5">
                                    <dt class="text-[11px] font-medium text-slate-500">Nomor surat</dt>
                                    <dd class="mt-0.5 break-words text-sm font-bold text-slate-900">{{ $resultKeluar->nomor_surat }}</dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3.5">
                                    <dt class="text-[11px] font-medium text-slate-500">Status</dt>
                                    <dd class="mt-0.5"><span class="ui-badge ui-badge-info">{{ $resultKeluar->status }}</span></dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3.5 sm:col-span-2">
                                    <dt class="text-[11px] font-medium text-slate-500">Perihal</dt>
                                    <dd class="mt-0.5 break-words text-sm font-semibold text-slate-800">{{ $resultKeluar->perihal }}</dd>
                                </div>
                            </dl>
                        @elseif($verificationResult)
                            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="rounded-xl bg-slate-50 p-3.5">
                                    <dt class="text-[11px] font-medium text-slate-500">Nomor surat</dt>
                                    <dd class="mt-0.5 break-words text-sm font-bold text-slate-900">{{ $verificationResult->nomor_surat }}</dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3.5">
                                    <dt class="text-[11px] font-medium text-slate-500">Tanggal</dt>
                                    <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $verificationResult->tanggal_surat->format('d M Y') }}</dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-3.5 sm:col-span-2">
                                    <dt class="text-[11px] font-medium text-slate-500">Penandatangan</dt>
                                    <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $verificationResult->penandatangan?->name ?? '—' }}</dd>
                                </div>
                                @if($verificationValid)
                                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 sm:col-span-2">
                                        <p class="text-sm font-bold text-emerald-800">Tanda Tangan Elektronik Sah</p>
                                        <p class="mt-0.5 text-xs text-emerald-700">Dokumen ditandatangani pada {{ $verificationResult->signed_at?->format('d M Y H:i') ?? '—' }}.</p>
                                    </div>
                                @else
                                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 sm:col-span-2">
                                        <p class="text-sm font-bold text-rose-800">Tanda Tangan Elektronik Tidak Valid</p>
                                        <p class="mt-0.5 text-xs text-rose-700">Dokumen belum final atau tanda tangannya tidak dapat diverifikasi.</p>
                                    </div>
                                @endif
                            </dl>
                        @endif
                    </div>
                </section>
            @else
                {{-- FORM --}}
                <section class="ui-card overflow-hidden">
                    <div class="grid grid-cols-2 border-b border-slate-100 bg-slate-50/70 p-1.5" role="tablist">
                        <button type="button" role="tab" aria-selected="{{ $activeTab === 'tracking' ? 'true' : 'false' }}"
                                wire:click="setActiveTab('tracking')"
                                class="min-h-11 rounded-xl px-3 text-[13px] font-bold transition-colors {{ $activeTab === 'tracking' ? 'bg-white text-[#1E40AF] shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                            Lacak Dokumen
                        </button>
                        <button type="button" role="tab" aria-selected="{{ $activeTab === 'verification' ? 'true' : 'false' }}"
                                wire:click="setActiveTab('verification')"
                                class="min-h-11 rounded-xl px-3 text-[13px] font-bold transition-colors {{ $activeTab === 'verification' ? 'bg-white text-[#1E40AF] shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                            Verifikasi QR
                        </button>
                    </div>

                    @if($activeTab === 'tracking')
                        <form wire:submit.prevent="performSearch" class="rb-form space-y-4 p-4 sm:p-6">
                            <div>
                                <label for="search">Nomor surat / nomor agenda</label>
                                <input id="search" wire:model.defer="search" type="text" placeholder="Contoh: 001/EXT/2026"
                                       class="ui-input !min-h-[48px] !text-base" autocomplete="off">
                                @if (session()->has('error'))
                                    <p class="mt-2 flex items-center gap-1.5 text-xs font-semibold text-rose-600">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                        {{ session('error') }}
                                    </p>
                                @endif
                            </div>
                            <button type="submit" wire:loading.attr="disabled" class="ui-btn ui-btn-primary ui-btn-block !min-h-[48px]">
                                <span wire:loading.remove wire:target="performSearch">Lacak surat</span>
                                <span wire:loading wire:target="performSearch">Mencari…</span>
                            </button>
                            <p class="text-center text-[11px] leading-relaxed text-slate-400">
                                Pencarian publik hanya menampilkan naskah bersifat terbuka.
                            </p>
                        </form>
                    @elseif($activeTab === 'verification')
                        <div x-data="{
                                scanner: null,
                                init() {
                                    if (typeof Html5Qrcode === 'undefined') { setTimeout(() => this.init(), 400); return; }
                                    this.startScanner();
                                },
                                startScanner() {
                                    if (!this.scanner) {
                                        this.scanner = new Html5Qrcode('qr-reader-direct');
                                        this.scanner.start(
                                            { facingMode: 'environment' },
                                            { fps: 10 },
                                            (decodedText) => {
                                                this.stopScanner();
                                                @this.set('verificationCode', decodedText);
                                                @this.call('verifyDocument');
                                            }
                                        ).catch(err => console.error('Kamera gagal dimulai:', err));
                                    }
                                },
                                stopScanner() {
                                    if (this.scanner) {
                                        this.scanner.stop().then(() => { this.scanner.clear(); this.scanner = null; }).catch(() => {});
                                    }
                                }
                            }" x-init="init()" x-on:livewire:navigating.window="stopScanner()" class="space-y-4 p-4 sm:p-6">
                            <div class="text-center">
                                <h2 class="text-sm font-bold text-slate-900">Pindai QR pada dokumen</h2>
                                <p class="mt-1 text-xs leading-relaxed text-slate-500">Arahkan kamera ke kode QR pada surat fisik untuk memeriksa keaslian tanda tangan elektronik.</p>
                            </div>

                            <div wire:ignore id="qr-reader-direct" class="mx-auto min-h-[200px] w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-slate-900"></div>

                            <input type="hidden" wire:model.defer="verificationCode" id="verificationCode">

                            @if (session()->has('verification_error'))
                                <p class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs font-semibold text-rose-700">{{ session('verification_error') }}</p>
                            @endif
                        </div>
                    @endif
                </section>
            @endif

            {{-- Tautan layanan --}}
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                <a href="{{ route('public.surat-masuk') }}" class="ui-card flex items-center gap-3 p-4 transition hover:border-blue-200 hover:bg-white">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-[#1E40AF]">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-bold text-slate-800">Input surat masuk eksternal</span>
                        <span class="block text-xs text-slate-500">Kirim dokumen resmi ke sekretariat</span>
                    </span>
                </a>
                <a href="{{ route('public.buku-tamu') }}" class="ui-card flex items-center gap-3 p-4 transition hover:border-blue-200 hover:bg-white">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-[#1E40AF]">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.114-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-bold text-slate-800">Isi buku tamu</span>
                        <span class="block text-xs text-slate-500">Catat kunjungan Anda ke kantor</span>
                    </span>
                </a>
            </div>
        </div>
    </main>

    <footer class="mx-auto w-full max-w-4xl px-4 pb-8 text-center text-[11px] text-slate-400">
        {{ $companyName }} · Sistem Informasi Persuratan Digital
    </footer>

    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
</div>
