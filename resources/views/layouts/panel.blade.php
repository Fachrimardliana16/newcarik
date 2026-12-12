@php
    $panel = $panel ?? 'app';
    $companyRaw = \App\Services\SettingsService::getCompanyName();

    // Nama panjang dipotong di kata terakhir agar tidak jadi "..." di sidebar.
    $companyWords = preg_split('/\s+/', trim($companyRaw)) ?: [];
    $companyShort = count($companyWords) > 2
        ? implode(' ', array_slice($companyWords, 0, 2))
        : $companyRaw;

    // Ikon garis (Heroicons outline) menggantikan bullet.
    // Judul halaman datang dari @section('title') pada view anak.
    $pageTitle = $title ?? trim($__env->yieldContent('title')) ?: 'Dasbor';
    if (is_string($pageTitle)) {
        $pageTitle = trim($pageTitle);
    }
    if ($pageTitle === '') {
        $pageTitle = 'Dasbor';
    }
    $pageSubtitle = $subtitle ?? trim($__env->yieldContent('subtitle'));
    $pageSubtitle = is_string($pageSubtitle) ? trim($pageSubtitle) : '';

    // Breadcrumb: grup menu (mis. "Persuratan") > label item aktif.
    $crumbGroup = null;
    $crumbLabel = null;

    foreach (($menu ?? []) as $groupName => $groupItems) {
        foreach ($groupItems as $gi) {
            if (! empty($gi['active'])) {
                $crumbGroup = $groupName;
                $crumbLabel = $gi['label'];
            }
        }
    }

    $crumbLabel ??= $pageTitle;

    // Panel yang boleh dibuka pengguna ini (tombol pindah panel).
    $panelLabels = ['superadmin' => 'Super Admin', 'admin' => 'Admin', 'app' => 'Aplikasi'];
    $panelOptions = [];

    foreach ($panelLabels as $pid => $plabel) {
        if (auth()->check() && auth()->user()->canAccessPanel($pid)) {
            $panelOptions[$pid] = $plabel;
        }
    }

    $iconFor = function (string $label): string {
        $l = strtolower($label);
        $p = [
            'surat masuk'   => 'M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z',
            'surat keluar'  => 'M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5',
            'disposisi'     => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z',
            'nota dinas'    => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
            'review'        => 'm21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z',
            'notulensi'     => 'M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25',
            'arsip'         => 'm20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z',
            'agenda'        => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
            'tamu'          => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
            'pengguna'      => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
            'peran'         => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
            'log'           => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
            'klasifikasi'   => 'M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z',
            'status'        => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
            'template'      => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
            'delegasi'      => 'M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5',
            'backup'        => 'M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z',
            'api'           => 'M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244',
            'pengaturan'    => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.256c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z',
            'sistem'        => 'M5.25 14.25h13.5m-13.5 0V6a2.25 2.25 0 0 1 2.25-2.25h9A2.25 2.25 0 0 1 18.75 6v8.25m-13.5 0-1.5 5.25h16.5l-1.5-5.25',
        ];

        foreach ($p as $needle => $path) {
            if (str_contains($l, $needle)) {
                return $path;
            }
        }

        return 'M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5';
    };
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="carik-build" content="{{ md5_file(public_path('build/manifest.json')) }}">

    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#1E40AF">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">

    <title>{{ $title ?? 'CARIK' }} — {{ $companyRaw }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>
<body class="min-h-dvh overflow-x-hidden bg-slate-100 font-sans text-slate-900 antialiased md:bg-[#1E40AF]">

<div class="flex min-h-dvh w-full items-start overflow-x-hidden">

    {{-- ================= Sidebar ================= --}}
    <aside class="sticky top-0 hidden h-dvh w-64 shrink-0 flex-col overflow-hidden lg:flex">
        {{-- Header logo + garis pemisah --}}
        <div class="flex items-center border-b border-white/15 px-5 py-4">
            <div class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-sm font-black text-[#1E40AF]">C</div>
            <div class="ml-3 min-w-0 flex-1">
                <p class="truncate text-[13px] font-bold leading-tight text-white" title="{{ $companyRaw }}">{{ $companyShort }}</p>
                <p class="truncate text-[10px] uppercase tracking-[0.12em] text-blue-200">{{ config("panel.panels.$panel.title") }}</p>
            </div>
        </div>

        <nav id="rb-sidebar" class="rb-nav min-h-0 flex-1 overflow-y-auto pb-4 pl-3 pt-4">
            {{-- Menu ACC dilebur ke dasbor: antrean tampil langsung di dasbor. --}}
            <a href="{{ route('panel.'.$panel.'.dashboard') }}"
               class="rb-item {{ request()->routeIs('panel.'.$panel.'.dashboard') ? 'is-active' : '' }}
                      mb-1 flex min-h-11 items-center gap-3 px-4 text-[13px] font-semibold
                      {{ request()->routeIs('panel.'.$panel.'.dashboard') ? '' : 'rounded-xl text-blue-100 hover:bg-white/10 hover:text-white' }}">
                <svg class="size-[19px] shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 6 20.25a2.25 2.25 0 0 1-2.25-2.25v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                </svg>
                <span class="truncate">Dasbor</span>
            </a>

            <a href="{{ route('panel.'.$panel.'.kalender') }}"
               class="rb-item {{ request()->routeIs('panel.'.$panel.'.kalender') ? 'is-active' : '' }}
                      mb-3 flex min-h-11 items-center gap-3 px-4 text-[13px] font-semibold
                      {{ request()->routeIs('panel.'.$panel.'.kalender') ? '' : 'rounded-xl text-blue-100 hover:bg-white/10 hover:text-white' }}">
                <svg class="size-[19px] shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                </svg>
                <span class="truncate">Kalender</span>
            </a>

            @foreach($menu ?? [] as $group => $items)
                <p class="mb-1 mt-3 px-3 text-[10px] font-bold uppercase tracking-[0.15em] text-blue-300">{{ $group }}</p>

                @foreach($items as $item)
                    <a href="{{ $item['url'] }}"
                       class="rb-item {{ $item['active'] ? 'is-active' : '' }}
                              mb-1 flex min-h-11 items-center gap-3 px-4 text-[13px] font-semibold
                              {{ $item['active'] ? '' : 'rounded-xl text-blue-100 hover:bg-white/10 hover:text-white' }}">
                        <svg class="size-[19px] shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2"
                             stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="{{ $iconFor($item['label']) }}" />
                        </svg>
                        <span class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="border-t border-white/15 px-5 py-4">
            <p class="text-[10px] leading-relaxed text-blue-200/90">
                Develop by <span class="font-semibold text-white">Department IT Tirta Perwira</span>
                <br>&copy; 2027
            </p>
        </div>
    </aside>

    {{-- ================= Kanvas ================= --}}
    <div class="min-w-0 flex-1 p-0 md:p-4">
        <div class="flex min-h-dvh w-full max-w-full flex-col overflow-x-hidden rounded-none bg-slate-100 md:min-h-[calc(100dvh-2rem)] md:rounded-[30px]">

            {{-- ===== Baris 1: Global Top Bar (navigasi & akun) ===== --}}
            <header class="sticky top-0 z-20 rounded-t-3xl bg-[#F1F5F9]/95 px-4 sm:rounded-t-[30px] sm:px-6 backdrop-blur sm:px-6">
                <div class="mb-4 flex w-full items-center justify-between gap-2 border-b border-slate-200/80 pb-3 pt-3 pr-0.5 md:mb-6 md:gap-3 md:pb-4 md:pt-5">
                    {{-- Kiri: hamburger (mobile) + breadcrumb (desktop) --}}
                    <button type="button" onclick="window.dispatchEvent(new CustomEvent('rb-buka-sidebar'))"
                            class="-ml-1 grid size-11 shrink-0 place-items-center rounded-xl text-slate-600 hover:bg-slate-200 md:hidden"
                            aria-label="Buka menu">
                        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <nav class="hidden min-w-0 items-center gap-2 text-sm sm:flex" aria-label="Breadcrumb">
                        @if($crumbGroup)
                            <span class="hidden truncate text-slate-500 sm:inline">{{ $crumbGroup }}</span>
                            <svg class="hidden size-3.5 shrink-0 text-slate-400 sm:block" fill="none" viewBox="0 0 24 24"
                                 stroke-width="2.2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        @endif
                        <span class="truncate font-semibold text-slate-800">{{ $crumbLabel ?? 'Dasbor' }}</span>
                    </nav>

                    {{-- Kanan: search, lonceng, avatar --}}
                    <div class="flex shrink-0 items-center gap-2 pl-1">
                        @if(request()->routeIs('panel.*.resource.index'))
                            <form method="GET" action="{{ url()->current() }}" class="relative hidden md:block">
                                <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-500"
                                     fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                     stroke-linecap="round" stroke-linejoin="round"><path d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                                <input type="search" name="q" value="{{ request('q') }}"
                                       placeholder="Cari {{ strtolower($pageTitle) }}…"
                                       class="w-full rounded-full bg-white py-2 pl-9 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#1E40AF]/30 sm:w-64">
                            </form>
                        @endif

                        {{-- Pindah panel (hanya bila pengguna punya lebih dari satu) --}}
                        @if(count($panelOptions) > 1)
                            <div x-data="{ pindah: false }" class="relative">
                                <button type="button" @click="pindah = !pindah"
                                        class="inline-flex h-10 items-center gap-1.5 rounded-full bg-white px-3 text-xs font-semibold text-slate-700 shadow-sm hover:text-[#1E40AF]"
                                        aria-label="Pindah panel">
                                    <svg class="size-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 6 20.25a2.25 2.25 0 0 1-2.25-2.25v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                                    </svg>
                                    <span class="hidden sm:inline">{{ $panelLabels[$panel] ?? 'Panel' }}</span>
                                    <svg class="size-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>

                                <div x-show="pindah" x-cloak @click.outside="pindah = false"
                                     class="absolute right-0 z-40 mt-2 w-56 overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-slate-200">
                                    <p class="border-b border-slate-100 px-4 py-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pindah panel</p>

                                    @foreach($panelOptions as $pid => $plabel)
                                        <a href="{{ route('panel.'.$pid.'.dashboard') }}"
                                           class="flex items-center justify-between px-4 py-2.5 text-sm font-medium
                                                  {{ $pid === $panel ? 'bg-blue-50 text-[#1E40AF]' : 'text-slate-700 hover:bg-slate-50' }}">
                                            {{ $plabel }}
                                            @if($pid === $panel)
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="m4.5 12.75 6 6 9-13.5" />
                                                </svg>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Lonceng --}}
                        <div x-data="notifikasi()" x-init="muat(); setInterval(() => muat(), 30000)" class="relative">
                            <button type="button" @click="buka = !buka; if (buka) muat()"
                                    class="relative grid size-10 place-items-center rounded-full bg-white text-slate-600 shadow-sm hover:text-[#1E40AF]"
                                    aria-label="Notifikasi">
                                <svg class="size-[18px]" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"
                                     stroke-linecap="round" stroke-linejoin="round"><path d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" /></svg>
                                <span x-show="jumlah > 0" x-text="jumlah"
                                      class="absolute -right-0.5 -top-0.5 grid size-5 place-items-center rounded-full bg-rose-500 text-[10px] font-bold text-white"></span>
                            </button>

                            <div x-show="buka" x-cloak @click.outside="buka = false"
                                 class="absolute right-0 z-40 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-slate-200">
                                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                                    <p class="text-sm font-bold">Notifikasi</p>
                                    <button type="button" @click="tandaiSemua()" class="text-xs font-semibold text-[#1E40AF] hover:underline">Tandai semua</button>
                                </div>

                                <template x-if="item.length === 0">
                                    <p class="px-4 py-8 text-center text-sm text-slate-500">Belum ada notifikasi.</p>
                                </template>

                                <ul class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                                    <template x-for="n in item" :key="n.id">
                                        <li>
                                            <a :href="n.url || '{{ route('panel.'.($panel).'.notifikasi') }}'"
                                               @click="baca(n.id)" class="block px-4 py-3 hover:bg-slate-50">
                                                <p class="text-sm font-semibold" :class="n.read ? 'text-slate-500' : 'text-slate-900'" x-text="n.title"></p>
                                                <p class="mt-0.5 line-clamp-2 text-xs text-slate-500" x-text="(n.body || '').replace(/\*\*(.+?)\*\*/g, '$1')"></p>
                                                <p class="mt-1 text-[10px] uppercase tracking-wide text-slate-400" x-text="n.at"></p>
                                            </a>
                                        </li>
                                    </template>
                                </ul>

                                <a href="{{ route('panel.'.($panel).'.notifikasi') }}"
                                   class="block border-t border-slate-100 px-4 py-3 text-center text-xs font-bold text-[#1E40AF] hover:bg-slate-50">
                                    Lihat semua
                                </a>
                            </div>
                        </div>

                        {{-- Menu profil --}}
                        <div x-data="{ terbuka: false }" class="relative">
                            <button type="button" @click="terbuka = !terbuka"
                                    class="grid size-10 place-items-center rounded-full bg-[#1E40AF] text-sm font-bold text-white ring-2 ring-white/60"
                                    aria-label="Menu profil">
                                {{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'U', 0, 1)) }}
                            </button>

                            <div x-show="terbuka" x-cloak @click.outside="terbuka = false"
                                 class="absolute right-0 z-40 mt-2 w-60 overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-slate-200">
                                <div class="border-b border-slate-100 px-4 py-3">
                                    <p class="truncate text-sm font-bold text-slate-800">{{ auth()->user()->name }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                                    <p class="mt-1 inline-block rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-bold uppercase text-[#1E40AF]">
                                        {{ auth()->user()->roles->pluck('name')->first() ?? 'pengguna' }}
                                    </p>
                                </div>

                                <a href="{{ route('panel.'.($panel).'.profil') }}"
                                   class="flex items-center gap-2.5 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                    <svg class="size-[18px] text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
                                    Ganti Profil
                                </a>

                                <a href="{{ url('/manual-book') }}"
                                   class="flex items-center gap-2.5 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                    <svg class="size-[18px] text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" /></svg>
                                    Manual Book
                                </a>

                                <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100">
                                    @csrf
                                    <button class="flex w-full items-center gap-2.5 px-4 py-3 text-sm font-medium text-rose-600 hover:bg-rose-50">
                                        <svg class="size-[18px]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-7.5A2.25 2.25 0 0 0 3.75 5.25v13.5A2.25 2.25 0 0 0 6 21h7.5a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" /></svg>
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- ===== Baris 2: Page Header & Action Toolbar ===== --}}
            <div class="px-4 sm:px-6">
                @if(request()->routeIs('panel.*.resource.index'))
                    <form method="GET" action="{{ url()->current() }}" class="relative mb-3 md:hidden">
                        <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-500"
                             fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                             stroke-linecap="round" stroke-linejoin="round"><path d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                        <input type="search" name="q" value="{{ request('q') }}"
                               placeholder="Cari {{ strtolower($pageTitle) }}…"
                               class="w-full rounded-full bg-white py-2.5 pl-9 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#1E40AF]/30">
                    </form>
                @endif

                <div class="mb-4 flex flex-wrap items-center justify-between gap-2 sm:mb-6 sm:gap-3">
                    <div class="min-w-0">
                        <h1 class="truncate text-lg font-semibold text-slate-800 sm:text-xl">{{ $pageTitle }}</h1>
                        @if($pageSubtitle !== '')
                            <p class="mt-0.5 truncate text-xs text-slate-500">{{ $pageSubtitle }}</p>
                        @endif
                    </div>

                    <div class="flex shrink-0 items-center gap-2 pl-1">
                        @yield('actions')
                    </div>
                </div>
            </div>

            {{-- Isi --}}
            <main class="w-full min-w-0 max-w-full flex-1 overflow-x-hidden px-3 pb-28 pt-3 sm:px-6 sm:pt-4 lg:pb-8">
                @if(session('status'))
                    <div class="mb-4 flex items-start gap-2 rounded-xl bg-white px-4 py-3 text-sm font-medium text-emerald-700 shadow-sm">
                        <span class="mt-0.5 size-2 shrink-0 rounded-full bg-emerald-500"></span>
                        {{ session('status') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</div>


{{-- ================= Drawer sidebar (mobile) ================= --}}
<div x-data="{ bukaSidebar: false }"
     x-on:rb-buka-sidebar.window="bukaSidebar = true"
     x-cloak class="md:hidden">
    {{-- Latar gelap --}}
    <div x-show="bukaSidebar" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @click="bukaSidebar = false"
         class="fixed inset-0 z-[60] bg-slate-900/60"></div>

    {{-- Panel --}}
    <aside x-show="bukaSidebar"
           x-transition:enter="transition ease-out duration-200"
           x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in duration-150"
           x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
           class="fixed inset-y-0 left-0 z-[61] flex w-72 max-w-[85vw] flex-col bg-[#1E40AF] shadow-2xl">
        <div class="flex items-center justify-between border-b border-white/15 px-4 py-3">
            <div class="flex min-w-0 items-center gap-3">
                <div class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-sm font-black text-[#1E40AF]">C</div>
                <div class="min-w-0">
                    <p class="truncate text-[13px] font-bold text-white">{{ $companyShort }}</p>
                    <p class="truncate text-[10px] uppercase tracking-[0.12em] text-blue-200">{{ config("panel.panels.$panel.title") }}</p>
                </div>
            </div>
            <button type="button" @click="bukaSidebar = false"
                    class="grid size-10 shrink-0 place-items-center rounded-xl text-blue-200 hover:bg-white/10"
                    aria-label="Tutup menu">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav class="min-h-0 flex-1 overflow-y-auto px-3 pb-6 pt-3">
            @foreach($menu ?? [] as $group => $items)
                <p class="mb-1 mt-3 px-3 text-[10px] font-bold uppercase tracking-[0.15em] text-blue-300">{{ $group }}</p>
                @foreach($items as $item)
                    <a href="{{ $item['url'] }}"
                       class="mb-1 flex min-h-11 items-center gap-3 rounded-xl px-4 text-[13px] font-semibold
                              {{ $item['active'] ? 'bg-white text-[#1E40AF]' : 'text-blue-100 hover:bg-white/10' }}">
                        <span class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="border-t border-white/15 px-5 py-4">
            <p class="text-[10px] leading-relaxed text-blue-200/90">
                Develop by <span class="font-semibold text-white">Department IT Tirta Perwira</span><br>&copy; 2027
            </p>
        </div>
    </aside>
</div>

{{-- Indikator memuat saat navigasi --}}
<div x-data="{ memuat: false }"
     x-on:livewire:navigating.window="memuat = true"
     x-on:livewire:navigated.window="memuat = false"
     x-cloak>
    <div x-show="memuat" class="fixed inset-x-0 top-0 z-[60] h-0.5 bg-[#1E40AF]">
        <div class="h-full w-1/3 animate-[geser_1s_ease-in-out_infinite] bg-white/70"></div>
    </div>
</div>

<style>
    @keyframes geser { 0% { transform: translateX(-100%); } 100% { transform: translateX(400%); } }
</style>

{{-- ================= Dock mobile ================= --}}
<nav class="fixed inset-x-0 bottom-0 z-50 rounded-t-2xl bg-[#1E40AF] pb-[env(safe-area-inset-bottom)] shadow-lg md:hidden">
    <div class="mx-auto flex max-w-lg items-stretch justify-around py-1">
        @foreach(array_slice($dock ?? [], 0, 5) as $item)
            <a href="{{ $item['url'] }}"
               class="flex min-h-14 flex-1 flex-col items-center justify-center gap-1 rounded-xl text-[10px] font-semibold
                      {{ $item['active'] ? 'bg-white/15 text-white' : 'text-blue-200' }}">
                <span class="text-base leading-none">{{ $item['icon'] ?? '•' }}</span>
                <span class="leading-tight">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>

<script>
    function notifikasi() {
        return {
            buka: false, jumlah: 0, item: [],
            async muat() {
                try {
                    const r = await fetch('{{ route('panel.'.($panel).'.notifikasi.data') }}', { headers: { 'Accept': 'application/json' } });
                    const d = await r.json();
                    this.jumlah = d.unread ?? 0;
                    this.item = d.items ?? [];
                } catch (e) {}
            },
            async baca(id) {
                try {
                    await fetch('{{ url('/') }}/{{ $panel }}/notifikasi/read/' + id, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                    });
                    this.muat();
                } catch (e) {}
            },
            async tandaiSemua() {
                try {
                    await fetch('{{ route('panel.'.($panel).'.notifikasi.read-all') }}', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                    });
                    this.muat();
                } catch (e) {}
            },
        };
    }

    // Sidebar: kembalikan posisi gulir setelah pindah halaman.
    (function () {
        const nav = document.getElementById('rb-sidebar');
        if (!nav) return;

        const key = 'rb-sidebar-scroll';

        const simpan = () => sessionStorage.setItem(key, String(nav.scrollTop));
        nav.addEventListener('scroll', simpan, { passive: true });
        window.addEventListener('beforeunload', simpan);

        const pulih = () => {
            const v = sessionStorage.getItem(key);
            if (v !== null) nav.scrollTop = parseInt(v, 10) || 0;
        };

        pulih();
        document.addEventListener('livewire:navigated', pulih);
    })();

    // Service worker: daftarkan, paksa cek pembaruan, dan muat ulang sekali
    // saat versi baru mengambil alih. Tanpa ini, cache lama terus menyajikan
    // CSS/JS basi sehingga perubahan tidak pernah terlihat.
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', (e) => {
            if (e.data && e.data.type === 'carik-reload' && !sessionStorage.getItem('rb-sw-reload')) {
                sessionStorage.setItem('rb-sw-reload', '1');
                location.reload();
            }
        });

        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' })
                .then((reg) => reg.update().catch(() => {}))
                .catch(() => {});
        });
    }
</script>
</body>
</html>
