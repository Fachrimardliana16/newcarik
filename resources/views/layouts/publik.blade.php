<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CARIK') — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-dvh bg-[#F4F6FB] font-sans text-slate-900 antialiased">
    <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-[#F4F6FB]/95 backdrop-blur">
        <div class="mx-auto flex h-16 w-full max-w-3xl items-center justify-between gap-3 px-4">
            <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-[#1E40AF] text-sm font-black text-white">C</span>
                <span class="min-w-0">
                    <span class="block truncate text-[13px] font-bold leading-tight text-slate-900">CARIK</span>
                    <span class="block truncate text-[10px] text-slate-500">Sistem Informasi Persuratan</span>
                </span>
            </a>
            <a href="{{ url('/') }}" class="ui-btn ui-btn-quiet ui-btn-sm !px-2.5">Beranda</a>
        </div>
    </header>

    <main>@yield('content')</main>

    <footer class="mx-auto w-full max-w-3xl px-4 pb-8 pt-2 text-center">
        <p class="text-[11px] leading-relaxed text-slate-400">
            Develop by <span class="font-semibold text-slate-500">Department IT Tirta Perwira</span> · &copy; {{ date('Y') }}
        </p>
    </footer>
</body>
</html>
