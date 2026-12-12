@extends('layouts.panel')

@section('title', 'Kalender Agenda')

@section('actions')
    <a href="{{ route('panel.'.$panel.'.resource.create', 'splaner') }}"
       class="inline-flex h-10 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-sm hover:bg-blue-900">
        + Tambah Agenda
    </a>
@endsection

@section('content')
@php
    $bulanNama = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hariNama = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
@endphp

<div class="w-full max-w-full box-border space-y-3">

    {{-- ============ Toolbar gaya Google Calendar ============ --}}
    <div class="flex w-full flex-wrap items-center justify-between gap-2 rounded-xl bg-white p-3 shadow-sm">
        <div class="flex items-center gap-2">
            <a href="{{ route('panel.'.$panel.'.kalender', ['bulan' => now()->month, 'tahun' => now()->year]) }}"
               class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Hari ini
            </a>
            <div class="flex items-center overflow-hidden rounded-lg border border-slate-200">
                <a href="{{ route('panel.'.$panel.'.kalender', ['bulan' => $prev->month, 'tahun' => $prev->year]) }}"
                   class="grid size-10 place-items-center text-slate-600 hover:bg-slate-50" aria-label="Bulan sebelumnya">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="m15 4.5-7.5 7.5 7.5 7.5"/></svg>
                </a>
                <a href="{{ route('panel.'.$panel.'.kalender', ['bulan' => $next->month, 'tahun' => $next->year]) }}"
                   class="grid size-10 place-items-center border-l border-slate-200 text-slate-600 hover:bg-slate-50" aria-label="Bulan berikutnya">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                </a>
            </div>
            <h1 class="text-base font-bold text-slate-800 sm:text-lg">
                {{ $bulanNama[$cursor->month] }} {{ $cursor->year }}
            </h1>
        </div>

        {{-- Tampilan: bulan / daftar (mirip Schedule di Google Calendar) --}}
        <div class="flex items-center overflow-hidden rounded-lg bg-slate-100 p-1">
            <a href="{{ route('panel.'.$panel.'.kalender', request()->only(['bulan','tahun']) + ['tampilan' => 'bulan']) }}"
               class="rounded-md px-3 py-1.5 text-xs font-semibold {{ ($tampilan ?? 'bulan') === 'bulan' ? 'bg-white text-blue-800 shadow-sm' : 'text-slate-600' }}">
                Bulan
            </a>
            <a href="{{ route('panel.'.$panel.'.kalender', request()->only(['bulan','tahun']) + ['tampilan' => 'daftar']) }}"
               class="rounded-md px-3 py-1.5 text-xs font-semibold {{ ($tampilan ?? 'bulan') === 'daftar' ? 'bg-white text-blue-800 shadow-sm' : 'text-slate-600' }}">
                Daftar
            </a>
        </div>
    </div>

    @if(($tampilan ?? 'bulan') === 'daftar')
        {{-- ================= Tampilan DAFTAR (schedule) ================= --}}
        <div class="w-full max-w-full box-border rounded-xl bg-white shadow-sm">
            @forelse($daftarAgenda as $tgl => $agendaHari)
                <div class="border-b border-slate-100 px-4 py-3 last:border-0">
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-800">
                        {{ \Illuminate\Support\Carbon::parse($tgl)->translatedFormat('d M Y') }}
                        @if(\Illuminate\Support\Carbon::parse($tgl)->isToday())
                            <span class="ml-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] text-emerald-700">Hari ini</span>
                        @endif
                    </p>

                    @foreach($agendaHari as $a)
                        <div class="mt-2 flex min-w-0 items-start gap-3">
                            <span class="mt-1.5 size-2.5 shrink-0 rounded-full bg-blue-800"></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $a->title }}</p>
                                <p class="truncate text-xs text-slate-500">
                                    {{ \Illuminate\Support\Carbon::parse($a->start_time)->format('H:i') }}
                                    @if($a->end_time)– {{ \Illuminate\Support\Carbon::parse($a->end_time)->format('H:i') }}@endif
                                    @if($a->location) · {{ $a->location }} @endif
                                </p>
                            </div>
                            @if($a->surat_masuk_id)
                                <span class="shrink-0 rounded-full bg-amber-50 px-2 py-1 text-[10px] font-bold uppercase text-amber-700">Dari surat</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="px-4 py-16 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada agenda bulan ini</p>
                    <p class="mt-1 text-xs text-slate-500">Agenda dari surat undangan akan muncul di sini.</p>
                </div>
            @endforelse
        </div>
    @else
        {{-- ================= Tampilan BULAN (grid) ================= --}}
        <div class="w-full max-w-full box-border overflow-hidden rounded-xl bg-white shadow-sm">
            <div class="grid grid-cols-7 border-b border-slate-100 bg-slate-50">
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

                    <div class="min-h-[76px] border-b border-r border-slate-100 p-1 last:border-r-0 sm:min-h-[104px]">
                        <div class="flex items-center justify-between">
                            <span class="grid size-6 place-items-center rounded-full text-[11px] font-semibold
                                {{ $hariIni ? 'bg-blue-800 text-white' : ($dalamBulan ? 'text-slate-700' : 'text-slate-300') }}">
                                {{ $tgl->day }}
                            </span>
                            @if($agendaSel->count() > 2)
                                <span class="text-[9px] font-bold text-slate-400">+{{ $agendaSel->count() - 2 }}</span>
                            @endif
                        </div>

                        {{-- Maksimal 2 agenda per sel, sisanya dihitung --}}
                        @foreach($agendaSel->take(2) as $a)
                            <a href="{{ route('panel.'.$panel.'.resource.show', ['splaner', $a->id]) }}"
                               class="mt-0.5 block truncate rounded bg-blue-50 px-1 py-0.5 text-[10px] font-semibold text-blue-800 hover:bg-blue-100"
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
    @endif

</div>
@endsection
