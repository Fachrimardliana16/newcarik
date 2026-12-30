<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi Dokumen Digital — {{ \App\Services\SettingsService::getCompanyName() }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-dvh bg-[#F4F6FB] font-sans text-slate-900 antialiased">
    <main class="mx-auto flex min-h-dvh w-full max-w-lg flex-col justify-center px-4 py-8">
        <div class="ui-card overflow-hidden">
            <div class="border-b border-slate-100 bg-[#1E40AF] px-5 py-6 text-center text-white">
                <div class="mx-auto grid size-12 place-items-center overflow-hidden rounded-2xl bg-white">
                    @if(\App\Services\SettingsService::getLogoLight())
                        <img src="{{ \App\Services\SettingsService::getLogoLight() }}" alt="Logo" class="size-9 object-contain">
                    @else
                        <span class="text-lg font-black text-[#1E40AF]">C</span>
                    @endif
                </div>
                <h1 class="mt-3 text-lg font-extrabold tracking-tight">{{ \App\Services\SettingsService::getCompanyName() }}</h1>
                <p class="mt-0.5 text-xs text-blue-100">Validasi Dokumen Resmi</p>
            </div>

            <div class="p-5 text-center">
                @if($isValid)
                    <span class="ui-badge ui-badge-success !px-3 !py-1.5 !text-xs">Dokumen Valid &amp; Asli</span>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">Dokumen ini telah terdaftar dan ditandatangani secara elektronik di sistem kami.</p>
                @else
                    <span class="ui-badge ui-badge-warning !px-3 !py-1.5 !text-xs">Status Dokumen: {{ $surat->status }}</span>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">Dokumen ini belum berstatus final atau tanda tangannya tidak dapat diverifikasi.</p>
                @endif
            </div>

            <dl class="space-y-3 border-t border-slate-100 p-5 text-sm">
                <div class="flex items-start justify-between gap-4"><dt class="text-slate-500">Nomor surat</dt><dd class="text-right font-semibold">{{ $surat->nomor_surat }}</dd></div>
                <div class="flex items-start justify-between gap-4"><dt class="text-slate-500">Tanggal surat</dt><dd class="text-right font-semibold">{{ $surat->tanggal_surat->format('d F Y') }}</dd></div>
                <div class="flex items-start justify-between gap-4"><dt class="text-slate-500">Perihal</dt><dd class="max-w-[62%] text-right font-semibold">{{ $surat->perihal }}</dd></div>
                <div class="flex items-start justify-between gap-4"><dt class="text-slate-500">Tujuan</dt><dd class="max-w-[62%] text-right font-semibold">{{ $surat->tujuan }}</dd></div>
                <div class="flex items-start justify-between gap-4">
                    <dt class="text-slate-500">Penandatangan</dt>
                    <dd class="text-right font-semibold">
                        {{ $surat->penandatangan->name ?? '—' }}
                        @if($surat->signed_by_plh)
                            <span class="mt-1 block text-[11px] font-normal text-amber-700">Plh: {{ $surat->signed_by_plh }}</span>
                        @endif
                        @if($surat->signed_at)
                            <span class="mt-1 block text-[11px] font-normal text-emerald-600">TTE {{ \Carbon\Carbon::parse($surat->signed_at)->isoFormat('D MMMM Y HH:mm') }}</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </div>
        <p class="mt-4 text-center text-[11px] text-slate-400">&copy; {{ date('Y') }} {{ \App\Services\SettingsService::getCompanyName() }} · Dicetak melalui CARIK</p>
    </main>
</body>
</html>
