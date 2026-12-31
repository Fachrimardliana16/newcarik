@extends('layouts.panel')

@section('title', 'Kalender Agenda')

@section('actions')
    <a href="{{ route('panel.'.$panel.'.resource.create', 'splaner') }}" class="rb-desktop-only ui-btn ui-btn-primary ui-btn-sm">
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
        Tambah Agenda
    </a>
@endsection

@section('content')
@php
    $bulanNama = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hariNama = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    $stats = $agendaStats ?? ['total' => 0, 'selesai' => 0, 'belum' => 0];
    $agendaFlat = $agendaFlat ?? collect();
@endphp

<div class="ui-page">

    {{-- ============ Widget ringkasan agenda bulan ============ --}}
    <div class="grid grid-cols-3 gap-2 sm:gap-3">
        <div class="ui-stat ui-stat-compact" data-tone="blue">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="ui-stat-label truncate">Agenda bulan ini</p>
                    <p class="ui-stat-value">{{ $stats['total'] }}</p>
                </div>
                <span class="ui-stat-icon"><svg class="size-[17px]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="{{ \App\Support\PanelMenu::icon('kalender') }}"/></svg></span>
            </div>
            <p class="ui-stat-hint truncate">Total agenda terjadwal</p>
        </div>
        <div class="ui-stat ui-stat-compact" data-tone="emerald">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="ui-stat-label truncate">Selesai</p>
                    <p class="ui-stat-value">{{ $stats['selesai'] }}</p>
                </div>
                <span class="ui-stat-icon"><svg class="size-[17px]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="{{ \App\Support\PanelMenu::icon('template-surat') }}"/></svg></span>
            </div>
            <p class="ui-stat-hint truncate">Agenda tuntas</p>
        </div>
        <div class="ui-stat ui-stat-compact" data-tone="amber">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="ui-stat-label truncate">Belum selesai</p>
                    <p class="ui-stat-value">{{ $stats['belum'] }}</p>
                </div>
                <span class="ui-stat-icon"><svg class="size-[17px]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="{{ \App\Support\PanelMenu::icon('status-surat') }}"/></svg></span>
            </div>
            <p class="ui-stat-hint truncate">Masih berjalan</p>
        </div>
    </div>

    {{-- ============ Toolbar gaya Google Calendar ============ --}}
    <div class="ui-card flex w-full flex-wrap items-center justify-between gap-2 p-2.5 sm:p-3">
        <div class="flex items-center gap-2">
            <a href="{{ route('panel.'.$panel.'.kalender', ['bulan' => now()->month, 'tahun' => now()->year]) }}"
               class="ui-btn ui-btn-secondary ui-btn-sm">
                Hari ini
            </a>
            <div class="flex items-center overflow-hidden rounded-[10px] border border-slate-200 bg-white">
                <a href="{{ route('panel.'.$panel.'.kalender', ['bulan' => $prev->month, 'tahun' => $prev->year]) }}"
                   class="grid size-10 place-items-center text-slate-600 hover:bg-slate-50 active:bg-slate-100" aria-label="Bulan sebelumnya">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="m15 4.5-7.5 7.5 7.5 7.5"/></svg>
                </a>
                <a href="{{ route('panel.'.$panel.'.kalender', ['bulan' => $next->month, 'tahun' => $next->year]) }}"
                   class="grid size-10 place-items-center border-l border-slate-200 text-slate-600 hover:bg-slate-50 active:bg-slate-100" aria-label="Bulan berikutnya">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                </a>
            </div>
            <h1 class="text-[15px] font-bold tracking-tight text-slate-900 sm:text-lg">
                {{ $bulanNama[$cursor->month] }} {{ $cursor->year }}
            </h1>
        </div>
    </div>

    {{-- ============ Kalender + daftar agenda (tinggi sidebar = tinggi kalender) ============ --}}
    <div class="relative w-full max-w-full box-border">
        <div class="min-w-0 space-y-3 lg:mr-[22.75rem]">
            {{-- ================= Tampilan BULAN (grid) ================= --}}
            <div class="ui-card w-full max-w-full overflow-hidden">
                <div class="grid grid-cols-7 border-b border-slate-100 bg-slate-50/80">
                    @foreach($hariNama as $h)
                        <div class="px-1 py-2 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $h }}</div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7">
                    @foreach($minggu as $sel)
                        @php
                            $tgl = $sel['tanggal'];
                            $dalamBulan = $tgl->month === $cursor->month;
                            $hariIni = $tgl->isToday();
                            $agendaSel = $agendaPerHari[$tgl->toDateString()] ?? collect();
                        @endphp

                        <div class="min-h-[68px] border-b border-r border-slate-100 p-1 last:border-r-0 sm:min-h-[100px] sm:p-1.5">
                            <div class="flex items-center justify-between">
                                <span class="grid size-6 place-items-center rounded-full text-[11px] font-semibold
                                    {{ $hariIni ? 'bg-[#1E40AF] text-white' : ($dalamBulan ? 'text-slate-700' : 'text-slate-300') }}">
                                    {{ $tgl->day }}
                                </span>
                                @if($agendaSel->count() > 2)
                                    <span class="text-[9px] font-bold text-slate-400">+{{ $agendaSel->count() - 2 }}</span>
                                @endif
                            </div>

                            {{-- Maksimal 2 agenda per sel, sisanya dihitung --}}
                            @foreach($agendaSel->take(2) as $a)
                                <a href="{{ route('panel.'.$panel.'.resource.show', ['splaner', $a->id]) }}"
                                   class="mt-0.5 block truncate rounded-md bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-[#1E3A8A] hover:bg-blue-100"
                                   title="{{ $a->title }}">
                                    {{ \Illuminate\Support\Carbon::parse($a->start_time)->format('H:i') }}
                                    {{ $a->title }}
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Keterangan warna --}}
            <div class="flex flex-wrap items-center gap-3 px-1 text-[11px] text-slate-500">
                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-blue-800"></span> Agenda</span>
                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-amber-500"></span> Diambil dari surat undangan</span>
            </div>
        </div>

        {{-- ============ Daftar seluruh agenda bulan (sidebar kanan, scroll internal) ============ --}}
        <aside class="ui-card mt-3 w-full p-4 lg:absolute lg:inset-y-0 lg:right-0 lg:mt-0 lg:flex lg:w-[22rem] lg:flex-col lg:overflow-hidden">
            <div class="flex shrink-0 items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div class="min-w-0">
                    <h2 class="text-sm font-bold text-slate-800">Agenda Bulan Ini</h2>
                    <p class="text-[11px] text-slate-500">{{ $bulanNama[$cursor->month] }} {{ $cursor->year }} · {{ $agendaFlat->count() }} agenda</p>
                </div>
                <button type="button"
                        onclick="salinLink(@js(request()->fullUrl()))"
                        class="ui-btn ui-btn-secondary ui-btn-sm !min-h-[36px] !px-2.5 text-[11px]">
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"/></svg>
                    Share
                </button>
            </div>

            <div class="min-h-0 flex-1 lg:overflow-y-auto lg:overscroll-contain lg:pr-1">
                @forelse($agendaFlat as $a)
                    @php
                        $gStart = $a->start_time->copy()->utc()->format('Ymd\THis\Z');
                        $gEnd = ($a->end_time ?? $a->start_time->copy()->addHour())->copy()->utc()->format('Ymd\THis\Z');
                        $gUrl = 'https://calendar.google.com/calendar/render?'.http_build_query([
                            'action' => 'TEMPLATE',
                            'text' => $a->title,
                            'dates' => $gStart.'/'.$gEnd,
                            'details' => $a->description ?? '',
                            'location' => $a->location ?? '',
                        ]);
                        $eventUrl = route('panel.'.$panel.'.resource.show', ['splaner', $a->id]);
                        $publicUrl = \Illuminate\Support\Facades\URL::signedRoute('agenda.publik', ['splaner' => $a->id]);
                        $statusSelesai = $a->status === 'Selesai';
                    @endphp
                    <div class="border-b border-slate-100 py-3 last:border-0">
                        <div class="flex items-start gap-2">
                            <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $a->surat_masuk_id ? 'bg-amber-500' : 'bg-blue-800' }}"></span>
                            <div class="min-w-0 flex-1">
                                <a href="{{ $eventUrl }}" class="block truncate text-sm font-semibold text-slate-800 hover:text-[#1E40AF]">{{ $a->title }}</a>
                                <p class="truncate text-[11px] text-slate-500">
                                    {{ \Illuminate\Support\Carbon::parse($a->start_time)->translatedFormat('d M') }} ·
                                    {{ \Illuminate\Support\Carbon::parse($a->start_time)->format('H:i') }}@if($a->end_time)–{{ \Illuminate\Support\Carbon::parse($a->end_time)->format('H:i') }}@endif
                                    @if($a->location) · {{ $a->location }} @endif
                                </p>
                                <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-[9px] font-bold uppercase
                                    {{ $statusSelesai ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $a->status }}
                                </span>
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1.5 pl-4">
                            <button type="button" onclick="bagikanAgenda(@js($publicUrl), @js($a->title))"
                                    class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 hover:bg-slate-50">
                                Share Link
                            </button>
                            <a href="{{ $gUrl }}" target="_blank" rel="noopener"
                               class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-[11px] font-semibold text-[#1E40AF] hover:bg-blue-50">
                                + Tambah ke Kalender
                            </a>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-slate-500">Belum ada agenda bulan ini.</p>
                @endforelse
            </div>
        </aside>
    </div>

</div>

<script>
    async function salinLink(url) {
        try {
            await navigator.clipboard.writeText(url);
            alert('Link berhasil disalin.');
        } catch (e) {
            window.prompt('Salin link berikut:', url);
        }
    }

    async function bagikanAgenda(url, title) {
        if (navigator.share) {
            try {
                await navigator.share({ title: title, url: url });
                return;
            } catch (e) {
                if (e && e.name === 'AbortError') return;
            }
        }
        await salinLink(url);
    }
</script>

<a href="{{ route('panel.'.$panel.'.resource.create', 'splaner') }}" class="rb-fab md:hidden" aria-label="Tambah agenda">
    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
    <span>Tambah</span>
</a>
@endsection
