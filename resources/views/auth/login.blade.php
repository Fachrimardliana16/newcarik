<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — CARIK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-slate-50">
<div class="grid min-h-dvh lg:grid-cols-2">

    <div class="relative hidden overflow-hidden bg-slate-900 lg:block">
        <div class="absolute inset-0 opacity-20"
             style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 32px 32px;"></div>
        <div class="relative flex h-full flex-col justify-center px-14 text-white">
            <div class="grid size-14 place-items-center rounded-3xl bg-amber-400 text-2xl font-black text-slate-900">C</div>
            <h1 class="mt-6 text-4xl font-black">{{ \App\Services\SettingsService::getCompanyName() }}</h1>
            <p class="mt-3 max-w-md text-sm uppercase tracking-[0.2em] text-white/60">Sistem Informasi Persuratan Digital</p>
            <p class="mt-8 max-w-md text-sm italic text-white/50">
                Layanan persuratan digital terpadu untuk efisiensi, keamanan, dan transparansi administrasi.
            </p>
        </div>
    </div>

    <div class="flex items-center justify-center px-5 py-12">
        <form method="POST" action="{{ route('login.store') }}" class="w-full max-w-sm space-y-5">
            @csrf
            <div>
                <h2 class="text-2xl font-extrabold">Selamat Datang</h2>
                <p class="mt-1 text-sm text-slate-500">Silakan masuk untuk mengakses dasbor.</p>
            </div>

            <div>
                <label for="username" class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Username</label>
                <input id="username" name="username" value="{{ old('username') }}" autofocus autocomplete="username"
                       class="min-h-11 w-full rounded-2xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-slate-400">
                @error('username') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div x-data="{ show: false }" class="relative">
                <label for="password" class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Kata Sandi</label>
                <input id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="current-password"
                       class="min-h-11 w-full rounded-2xl border border-slate-200 bg-white px-4 pr-12 text-sm outline-none focus:border-slate-400">
                <button type="button" @click="show = !show"
                        class="absolute bottom-0 right-1 grid size-11 place-items-center rounded-2xl text-xs font-bold text-slate-500 hover:bg-slate-100"
                        x-text="show ? 'TUTUP' : 'LIHAT'"></button>
                @error('password') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
            </div>

            <label class="flex min-h-11 items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300">
                Ingat saya
            </label>

            <button class="min-h-12 w-full rounded-2xl bg-slate-900 text-sm font-bold text-white hover:bg-slate-800">
                Masuk ke Sistem
            </button>

            <p class="pt-2 text-center text-[11px] uppercase tracking-widest text-slate-400">
                Powered by CARIK APP &copy; {{ date('Y') }}
            </p>
        </form>
    </div>
</div>
</body>
</html>
