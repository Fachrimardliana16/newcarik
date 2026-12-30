<div class="min-h-dvh bg-[#F4F6FB] font-sans text-slate-900">
    <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-[#F4F6FB]/95 backdrop-blur">
        <div class="mx-auto flex h-16 w-full max-w-3xl items-center justify-between gap-3 px-4">
            <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5">
                @if($logoLight)
                    <img src="{{ $logoLight }}" alt="Logo" class="h-9 w-auto max-w-[72px] object-contain">
                @else
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-[#1E40AF] text-sm font-black text-white">C</span>
                @endif
                <span class="min-w-0">
                    <span class="block truncate text-[13px] font-bold leading-tight text-slate-900">{{ $companyName }}</span>
                    <span class="block text-[10px] text-slate-500">Buku Tamu Digital</span>
                </span>
            </a>
            <a href="{{ url('/') }}" class="ui-btn ui-btn-quiet ui-btn-sm !px-2.5">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                Beranda
            </a>
        </div>
    </header>

    <main class="mx-auto w-full max-w-2xl px-4 pb-12 pt-6 sm:pt-8">
        <div class="mb-5">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-[28px]">Buku tamu</h1>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-500">Selamat datang. Lengkapi data kunjungan Anda agar petugas yang dituju dapat menerima pemberitahuan.</p>
        </div>

        @if (session()->has('error'))
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-sm font-medium text-rose-700">{{ session('error') }}</div>
        @endif

        @if($isSubmitted)
            <div class="ui-card ui-card-pad text-center sm:p-8">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                </span>
                <h2 class="mt-4 text-lg font-bold text-slate-900">Terima kasih</h2>
                <p class="mx-auto mt-1.5 max-w-sm text-sm leading-relaxed text-slate-500">
                    Data kunjungan Anda sudah tercatat dan petugas yang dituju telah menerima notifikasi. Silakan menunggu konfirmasi.
                </p>
                <button wire:click="isiLagi" class="ui-btn ui-btn-primary mt-5">Isi tamu lain</button>
            </div>
        @else
            <form wire:submit="submit" class="rb-form ui-card overflow-hidden">
                <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
                    <h2 class="text-sm font-bold text-slate-900">Data kunjungan</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Kolom bertanda <span class="text-rose-500">*</span> wajib diisi.</p>
                </div>
                <div class="ui-form-grid p-4 sm:p-6">
                    <div class="ui-span-2">
                        <label for="nama_lengkap">Nama lengkap <span class="text-rose-500">*</span></label>
                        <input id="nama_lengkap" type="text" wire:model="nama_lengkap" class="ui-input" placeholder="Nama lengkap Anda" required>
                        @error('nama_lengkap') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="instansi_asal">Instansi asal</label>
                        <input id="instansi_asal" type="text" wire:model="instansi_asal" class="ui-input" placeholder="Nama instansi / perusahaan">
                        @error('instansi_asal') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="no_hp">Nomor HP</label>
                        <input id="no_hp" type="tel" wire:model="no_hp" class="ui-input" placeholder="08xxxxxxxxxx">
                        @error('no_hp') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="ui-span-2">
                        <label for="nama_tujuan">Pegawai / bagian yang dituju <span class="text-rose-500">*</span></label>
                        <input id="nama_tujuan" type="text" wire:model="nama_tujuan" class="ui-input" placeholder="Contoh: Budi Santoso / Bagian Keuangan" required>
                        @error('nama_tujuan') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="ui-span-2">
                        <label for="keperluan">Keperluan <span class="text-rose-500">*</span></label>
                        <textarea id="keperluan" wire:model="keperluan" rows="4" class="ui-textarea" placeholder="Tuliskan keperluan kunjungan…" required></textarea>
                        @error('keperluan') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="border-t border-slate-100 bg-slate-50/70 p-3.5 sm:px-6 sm:py-4">
                    <button type="submit" class="ui-btn ui-btn-primary ui-btn-block !min-h-[46px]">
                        <span wire:loading.remove wire:target="submit">Kirim data kunjungan</span>
                        <span wire:loading wire:target="submit">Memproses…</span>
                    </button>
                </div>
            </form>
        @endif
    </main>
</div>
