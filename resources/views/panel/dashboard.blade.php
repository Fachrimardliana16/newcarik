@extends('layouts.panel')

@section('content')
    <div class="grid w-full max-w-full grid-cols-3 gap-2 box-border sm:gap-4">
        @foreach($stats as $s)
            <div class="rounded-xl bg-white shadow-sm p-5">
                <p class="truncate text-[10px] font-semibold uppercase tracking-wide text-slate-400 sm:text-xs">{{ $s['label'] }}</p>
                <p class="mt-2 text-3xl font-black tabular-nums text-slate-900">{{ $s['value'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Banner tautan ke halaman ACC dihapus: antreannya sudah tampil di bawah. --}}

    {{-- ================= Menunggu ACC (langsung di dasbor) ================= --}}
@php $adaAntrean = ($antreanMasuk->count() ?? 0) + ($antreanKeluar->count() ?? 0); @endphp

<section class="mt-4 w-full max-w-full box-border rounded-xl bg-white shadow-sm">
    <header class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
        <h2 class="text-sm font-bold text-slate-800">Menunggu ACC Saya</h2>
        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold uppercase text-amber-700">
            {{ $adaAntrean }} naskah
        </span>
    </header>

    @if($adaAntrean === 0)
        <div class="px-4 py-8 text-center">
            <p class="text-sm font-semibold text-slate-700">Tidak ada naskah menunggu persetujuan Anda</p>
            <p class="mt-1 text-xs text-slate-500">Naskah yang perlu Anda setujui akan muncul di sini.</p>
        </div>
    @else
        <ul class="divide-y divide-slate-100">
            @foreach($antreanMasuk as $a)
                <li class="flex min-w-0 items-center justify-between gap-3 px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ $a->perihal }}</p>
                        <p class="truncate text-xs text-slate-500">
                            {{ $a->nomor_surat }} · {{ $a->pengirim }}
                            · {{ $a->statusSurat?->nama ?? '—' }}
                        </p>
                    </div>
                    <a href="{{ route('panel.'.$panel.'.resource.show', ['surat-masuk', $a->id]) }}"
                       class="shrink-0 rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900">
                        Tinjau
                    </a>
                </li>
            @endforeach

            @foreach($antreanKeluar as $a)
                <li class="flex min-w-0 items-center justify-between gap-3 px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ $a->perihal }}</p>
                        <p class="truncate text-xs text-slate-500">
                            {{ $a->nomor_surat }} · Surat keluar · menunggu tanda tangan
                        </p>
                    </div>
                    <a href="{{ route('panel.'.$panel.'.resource.show', ['surat-keluar', $a->id]) }}"
                       class="shrink-0 rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                        Tanda tangani
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<div class="mt-4 grid w-full max-w-full box-border gap-3 sm:mt-6 sm:gap-4 lg:grid-cols-2">
        <section class="w-full max-w-full min-w-0 box-border rounded-xl bg-white shadow-sm">
            <header class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
                <h2 class="text-sm font-bold">Agenda hari ini</h2>
                <a href="{{ route('panel.'.$panel.'.kalender') }}" class="text-xs font-bold text-slate-500 hover:underline">Kalender</a>
            </header>
            <ul class="divide-y divide-slate-100">
                @forelse($agendaHariIni ?? [] as $a)
                    <li class="flex min-w-0 items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold">{{ $a->title }}</p>
                            <p class="text-xs text-slate-500">{{ $a->start_time->format('H:i') }} · {{ $a->location ?: 'tanpa lokasi' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-700">{{ $a->status }}</span>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada agenda hari ini.</li>
                @endforelse
            </ul>
        </section>

        <section class="w-full max-w-full min-w-0 box-border rounded-xl bg-white shadow-sm">
            <header class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
                <h2 class="text-sm font-bold">Notifikasi terbaru</h2>
                <a href="{{ route('panel.'.$panel.'.notifikasi') }}" class="text-xs font-bold text-slate-500 hover:underline">Semua</a>
            </header>
            <ul class="divide-y divide-slate-100">
                @forelse($notifikasi ?? [] as $n)
                    <li class="px-5 py-3 {{ $n->read_at ? '' : 'bg-amber-50/40' }}">
                        <p class="truncate text-sm font-semibold">{{ $n->data['title'] ?? '' }}</p>
                        <p class="text-xs text-slate-500">{!! \App\Support\Notify::teksAman($n->data['body'] ?? '') !!}</p>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Belum ada notifikasi.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="mt-4 w-full max-w-full box-border rounded-xl bg-white shadow-sm sm:mt-6">
        <header class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-bold">Surat masuk terbaru untuk saya</h2>
        </header>
        <ul class="divide-y divide-slate-100">
            @forelse($terbaru as $s)
                <li class="flex min-w-0 items-center justify-between gap-3 px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold">{{ $s->perihal }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $s->nomor_surat }} · {{ $s->pengirim }}</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-600">
                        {{ $s->statusSurat->nama ?? 'Draft' }}
                    </span>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">Belum ada surat masuk.</li>
            @endforelse
        </ul>
    </section>
@endsection
