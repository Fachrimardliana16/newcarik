@extends('layouts.publik')

@section('title', $agenda->title)

@section('content')
    <div class="mx-auto w-full max-w-2xl px-4 py-8">
        <div class="ui-card ui-card-pad ring-1 ring-slate-200 sm:p-8">
            <span class="inline-block rounded-full px-3 py-1 text-[10px] font-bold uppercase tracking-wide
                {{ $agenda->status === 'Selesai' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                {{ $agenda->status }}
            </span>

            <h1 class="mt-4 text-2xl font-extrabold leading-tight text-slate-900">{{ $agenda->title }}</h1>

            <dl class="mt-6 space-y-4 text-sm">
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Tanggal</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">
                        {{ $agenda->start_time->translatedFormat('l, d F Y') }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Waktu</dt>
                    <dd class="mt-0.5 font-semibold text-slate-800">
                        {{ $agenda->start_time->format('H:i') }}
                        @if($agenda->end_time)– {{ $agenda->end_time->format('H:i') }}@endif
                    </dd>
                </div>
                @if($agenda->location)
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Lokasi</dt>
                        <dd class="mt-0.5 font-semibold text-slate-800">{{ $agenda->location }}</dd>
                    </div>
                @endif
                @if($agenda->description)
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Keterangan</dt>
                        <dd class="mt-0.5 whitespace-pre-line leading-relaxed text-slate-700">{{ $agenda->description }}</dd>
                    </div>
                @endif
            </dl>

            <p class="mt-8 border-t border-slate-100 pt-4 text-[11px] text-slate-400">
                Agenda dibagikan melalui Sistem Informasi Persuratan Digital.
            </p>
        </div>
    </div>
@endsection
