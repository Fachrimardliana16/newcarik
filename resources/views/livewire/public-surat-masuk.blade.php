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
                    <span class="block text-[10px] text-slate-500">Sistem Persuratan Digital</span>
                </span>
            </a>
            <a href="{{ url('/') }}" class="ui-btn ui-btn-quiet ui-btn-sm !px-2.5">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                Beranda
            </a>
        </div>
    </header>

    <main class="mx-auto w-full max-w-3xl px-4 pb-12 pt-6 sm:pt-8">
        <div class="mb-5">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-[28px]">Kirim surat masuk</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-relaxed text-slate-500">
                Sampaikan dokumen resmi ke Sekretariat secara digital. Surat akan diverifikasi petugas sebelum diproses.
            </p>
        </div>

        @if (session()->has('success'))
            <div class="mb-4 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-emerald-800">
                <svg class="mt-0.5 size-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                <div>
                    <p class="text-sm font-bold">{{ session('success') }}</p>
                    <p class="mt-0.5 text-xs leading-relaxed">Simpan nomor surat Anda untuk melacak status di halaman utama.</p>
                </div>
            </div>
        @endif

        <form wire:submit.prevent="save" class="rb-form ui-card overflow-hidden">
            <div class="border-b border-slate-100 px-4 py-4 sm:px-6">
                <h2 class="text-sm font-bold text-slate-900">Data surat</h2>
                <p class="mt-0.5 text-xs text-slate-500">Semua kolom bertanda <span class="text-rose-500">*</span> wajib diisi.</p>
            </div>

            <div class="ui-form-grid p-4 sm:p-6">
                <div class="ui-span-2">
                    <label for="nomor_surat">Nomor surat <span class="text-rose-500">*</span></label>
                    <input wire:model="nomor_surat" type="text" id="nomor_surat" placeholder="Contoh: 123/EXT/I/2026" class="ui-input" required>
                    @error('nomor_surat') <p class="ui-error">{{ $message }}</p> @enderror
                </div>

                <div class="ui-span-2">
                    <label for="pengirim">Instansi / nama pengirim <span class="text-rose-500">*</span></label>
                    <input wire:model="pengirim" type="text" id="pengirim" placeholder="Contoh: PT Maju Bersama / Ahmad Salim" class="ui-input" required>
                    @error('pengirim') <p class="ui-error">{{ $message }}</p> @enderror
                </div>

                <div class="ui-span-2">
                    <label for="perihal">Perihal <span class="text-rose-500">*</span></label>
                    <input wire:model="perihal" type="text" id="perihal" placeholder="Contoh: Undangan Rapat Koordinasi" class="ui-input" required>
                    @error('perihal') <p class="ui-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tanggal_surat">Tanggal surat <span class="text-rose-500">*</span></label>
                    <input wire:model="tanggal_surat" type="date" id="tanggal_surat" class="ui-input" required>
                    @error('tanggal_surat') <p class="ui-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="file">Dokumen (PDF/JPG/PNG) <span class="text-rose-500">*</span></label>
                    <input wire:model="file" type="file" id="file" accept=".pdf,.jpg,.jpeg,.png" class="ui-file">
                    <p class="ui-help">Maksimal 10 MB.</p>
                    <div wire:loading wire:target="file" class="mt-1 text-xs font-semibold text-[#1E40AF]">Mengunggah file…</div>
                    @error('file') <p class="ui-error">{{ $message }}</p> @enderror
                </div>

                <div class="ui-span-2">
                    <label for="isi_ringkas">Isi ringkas <span class="font-normal text-slate-400">(opsional)</span></label>
                    <textarea wire:model="isi_ringkas" id="isi_ringkas" rows="3" placeholder="Jelaskan secara singkat isi surat…" class="ui-textarea"></textarea>
                    @error('isi_ringkas') <p class="ui-error">{{ $message }}</p> @enderror
                </div>

                <div class="ui-span-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5 sm:p-4">
                    <label>Verifikasi keamanan <span class="text-rose-500">*</span></label>
                    <div class="mt-1 flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div class="inline-flex min-h-12 items-center justify-center rounded-lg border border-slate-200 bg-white px-5 text-xl font-extrabold tracking-wide text-[#1E40AF]">
                            {{ $num1 }} + {{ $num2 }} = ?
                        </div>
                        <input wire:model.defer="user_answer" type="number" inputmode="numeric" placeholder="Jawaban" aria-label="Jawaban CAPTCHA"
                               class="ui-input flex-1 !text-base !font-bold">
                    </div>
                    @error('user_answer') <p class="ui-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="border-t border-slate-100 bg-slate-50/70 p-3.5 sm:px-6 sm:py-4">
                <button type="submit" wire:loading.attr="disabled" class="ui-btn ui-btn-primary ui-btn-block !min-h-[46px]">
                    <span wire:loading.remove wire:target="save">Kirim dokumen</span>
                    <span wire:loading wire:target="save">Memproses dokumen…</span>
                </button>
            </div>
        </form>
    </main>
</div>
