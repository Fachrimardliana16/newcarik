<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CARIK') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-dvh bg-slate-100 font-sans text-slate-900 antialiased">

    {{-- Header ringkas untuk halaman publik (daftar hadir & verifikasi). --}}
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex w-full max-w-2xl items-center gap-3 px-4 py-3">
            <div class="grid size-9 shrink-0 place-items-center rounded-xl bg-[#1E40AF] text-sm font-black text-white">C</div>
            <div class="min-w-0">
                <p class="truncate text-[13px] font-bold text-slate-800">CARIK</p>
                <p class="truncate text-[10px] uppercase tracking-[0.12em] text-slate-500">Sistem Informasi Persuratan</p>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="mx-auto w-full max-w-2xl px-4 py-6 text-center">
        <p class="text-[10px] leading-relaxed text-slate-400">
            Develop by <span class="font-semibold text-slate-500">Department IT Tirta Perwira</span><br>&copy; 2027
        </p>
    </footer>

</body>
</html>
