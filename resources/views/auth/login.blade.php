<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — CARIK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-[#F4F6FB] font-sans text-slate-900">
<div class="grid min-h-dvh lg:grid-cols-[1.05fr_1fr]">
    {{-- Panel brand (desktop) --}}
    <section class="relative hidden flex-col justify-between overflow-hidden bg-[#1E40AF] p-10 text-white lg:flex xl:p-14">
        <div class="flex items-center gap-3">
            <div class="grid size-11 place-items-center rounded-2xl bg-white text-lg font-black text-[#1E40AF]">C</div>
            <div>
                <p class="text-sm font-bold leading-tight">CARIK</p>
                <p class="text-[11px] text-blue-200">Sistem Informasi Persuratan Digital</p>
            </div>
        </div>

        <div class="max-w-md">
            <p class="text-3xl font-extrabold leading-tight tracking-tight">{{ \App\Services\SettingsService::getCompanyName() }}</p>
            <p class="mt-3 text-sm leading-relaxed text-blue-100/90">
                Tata kelola surat masuk, surat keluar, nota dinas, disposisi, dan arsip dalam satu alur kerja yang tertib, aman, dan dapat diaudit.
            </p>
            <div class="mt-8 grid grid-cols-2 gap-3 text-xs">
                <div class="rounded-xl border border-white/15 bg-white/5 p-3.5">
                    <p class="font-bold">Alur berjenjang</p>
                    <p class="mt-1 leading-relaxed text-blue-100/80">Disposisi dan persetujuan mengikuti struktur organisasi.</p>
                </div>
                <div class="rounded-xl border border-white/15 bg-white/5 p-3.5">
                    <p class="font-bold">TTE &amp; verifikasi QR</p>
                    <p class="mt-1 leading-relaxed text-blue-100/80">Tanda tangan elektronik dengan verifikasi publik.</p>
                </div>
            </div>
        </div>

        <p class="text-[11px] text-blue-200/80">Powered by CARIK APP &copy; {{ date('Y') }}</p>
    </section>

    {{-- Form --}}
    <section class="flex items-center justify-center px-4 py-8 sm:px-8">
        <div class="w-full max-w-sm">
            <div class="mb-7 flex items-center gap-3 lg:hidden">
                <div class="grid size-11 place-items-center rounded-2xl bg-[#1E40AF] text-lg font-black text-white">C</div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-slate-900">{{ \App\Services\SettingsService::getCompanyName() }}</p>
                    <p class="text-[11px] text-slate-500">Sistem Informasi Persuratan Digital</p>
                </div>
            </div>

            <div class="ui-card p-5 sm:p-6">
                <div class="mb-5">
                    <h1 class="text-xl font-extrabold tracking-tight text-slate-900">Masuk ke akun</h1>
                    <p class="mt-1 text-[13px] text-slate-500">Gunakan username dan kata sandi yang diberikan pengelola sistem.</p>
                </div>

                <form method="POST" action="{{ route('login.store') }}" class="rb-form space-y-4">
                    @csrf
                    <div>
                        <label for="username">Username</label>
                        <input id="username" name="username" value="{{ old('username') }}" autofocus autocomplete="username"
                               class="ui-input" placeholder="Masukkan username" required>
                        @error('username') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>

                    <div x-data="{ show: false }" class="relative">
                        <label for="password">Kata sandi</label>
                        <input id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="current-password"
                               class="ui-input !pr-16" placeholder="Masukkan kata sandi" required>
                        <button type="button" @click="show = !show"
                                class="absolute bottom-0 right-1 grid h-11 w-14 place-items-center rounded-lg text-[11px] font-bold text-slate-500 hover:bg-slate-100"
                                :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                x-text="show ? 'Tutup' : 'Lihat'"></button>
                        @error('password') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-[13px] text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 text-[#1E40AF]">
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" class="ui-btn ui-btn-primary ui-btn-block !min-h-[46px]">Masuk ke sistem</button>
                </form>
            </div>

            <p class="mt-5 text-center text-[11px] text-slate-400">
                Butuh akses? Hubungi pengelola sistem persuratan.
            </p>
        </div>
    </section>
</div>
</body>
</html>
