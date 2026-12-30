<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi Nota Dinas — {{ \App\Services\SettingsService::getCompanyName() }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-dvh bg-[#F4F6FB] font-sans text-slate-900 antialiased">
    <main class="mx-auto flex min-h-dvh w-full max-w-lg flex-col justify-center px-4 py-8">
        <div class="ui-card overflow-hidden">
            <div class="border-b border-slate-100 bg-[#1E40AF] px-5 py-6 text-center text-white">
                <div class="mx-auto grid size-12 place-items-center rounded-2xl bg-white text-lg font-black text-[#1E40AF]">C</div>
                <h1 class="mt-3 text-lg font-extrabold tracking-tight">{{ \App\Services\SettingsService::getCompanyName() }}</h1>
                <p class="mt-0.5 text-xs text-blue-100">Validasi Nota Dinas Elektronik</p>
            </div>
            <div class="p-5 text-center">
                @if($isValid)
                    <span class="ui-badge ui-badge-success !px-3 !py-1.5 !text-xs">Dokumen Valid &amp; Asli</span>
                @else
                    <span class="ui-badge ui-badge-warning !px-3 !py-1.5 !text-xs">Belum Final / Tidak Valid</span>
                @endif
            </div>
            <dl class="space-y-3 border-t border-slate-100 p-5 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Nomor</dt><dd class="text-right font-semibold">{{ $nota->nomor_nota }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Tanggal</dt><dd class="text-right font-semibold">{{ optional($nota->tanggal)->format('d F Y') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Perihal</dt><dd class="max-w-[62%] text-right font-semibold">{{ $nota->perihal }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Jenis</dt><dd class="text-right font-semibold">{{ $nota->jenis_label }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Penandatangan</dt><dd class="text-right font-semibold">{{ $nota->signer->name ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Status</dt><dd class="text-right font-semibold">{{ $nota->status }}</dd></div>
            </dl>
        </div>
        <p class="mt-4 text-center text-[11px] text-slate-400">&copy; {{ date('Y') }} {{ \App\Services\SettingsService::getCompanyName() }} · Dicetak melalui CARIK</p>
    </main>
</body>
</html>
