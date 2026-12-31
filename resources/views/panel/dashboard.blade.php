@extends('layouts.panel')

@section('content')
@php
    $adaAntrean = ($antreanMasuk->count() ?? 0) + ($antreanKeluar->count() ?? 0);
    $ikonStat = [
        'Surat Masuk' => 'M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z',
        'Menunggu ACC' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'Surat Keluar Saya' => 'M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5',
    ];
    $toneStat = [
        'Surat Masuk' => 'blue',
        'Menunggu ACC' => 'amber',
        'Surat Keluar Saya' => 'emerald',
    ];
    $hintStat = [
        'Surat Masuk' => 'Total naskah yang dapat Anda lihat',
        'Menunggu ACC' => 'Perlu persetujuan atau tanda tangan Anda',
        'Surat Keluar Saya' => 'Naskah yang Anda buat',
    ];
    $bolehBuatKeluar = auth()->user()->can('create_surat::keluar');
    $bolehBuatMasuk = auth()->user()->can('create_surat::masuk');
@endphp

<div class="ui-page">
    {{-- Statistik ringkas --}}
    <section aria-label="Ringkasan" class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3.5">
        @foreach($stats as $s)
            <div class="ui-stat {{ $loop->first ? 'col-span-2 sm:col-span-1' : '' }}" data-tone="{{ $toneStat[$s['label']] ?? 'slate' }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="ui-stat-label truncate">{{ $s['label'] }}</p>
                        <p class="ui-stat-value">{{ $s['value'] }}</p>
                    </div>
                    <span class="ui-stat-icon">
                        <svg class="size-[18px]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $ikonStat[$s['label']] ?? 'M4.5 12h15' }}"/></svg>
                    </span>
                </div>
                <p class="ui-stat-hint">{{ $hintStat[$s['label']] ?? '' }}</p>
            </div>
        @endforeach
    </section>

    {{-- Pintasan aksi --}}
    @if($bolehBuatMasuk || $bolehBuatKeluar)
        <section class="flex flex-wrap gap-2" aria-label="Aksi cepat">
            @if($bolehBuatMasuk)
                <a href="{{ route('panel.'.$panel.'.resource.create', 'surat-masuk') }}" class="ui-btn ui-btn-secondary ui-btn-sm">
                    <svg class="size-4 text-[#1E40AF]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Catat Surat Masuk
                </a>
            @endif
            @if($bolehBuatKeluar)
                <a href="{{ route('panel.'.$panel.'.resource.create', 'surat-keluar') }}" class="ui-btn ui-btn-secondary ui-btn-sm">
                    <svg class="size-4 text-[#1E40AF]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Buat Surat Keluar
                </a>
            @endif
            <a href="{{ route('panel.'.$panel.'.kalender') }}" class="ui-btn ui-btn-quiet ui-btn-sm">Buka Kalender</a>
        </section>
    @endif

    <div class="grid gap-3.5 lg:grid-cols-12 lg:gap-4">
        {{-- Kolom utama --}}
        <div class="flex flex-col gap-3.5 lg:col-span-8 lg:gap-4">
            {{-- Antrean persetujuan --}}
            <section class="ui-card">
                <header class="ui-card-head">
                    <div>
                        <h2 class="ui-card-title">Menunggu ACC Saya</h2>
                        <p class="ui-card-subtitle">Naskah yang perlu keputusan atau tanda tangan Anda.</p>
                    </div>
                    <span class="ui-badge {{ $adaAntrean > 0 ? 'ui-badge-warning' : 'ui-badge-success' }}">{{ $adaAntrean }} naskah</span>
                </header>

                @if($adaAntrean === 0)
                    <div class="ui-empty">
                        <span class="ui-empty-icon">
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                        </span>
                        <p class="ui-empty-title">Antrean bersih</p>
                        <p class="ui-empty-text">Tidak ada naskah yang menunggu persetujuan Anda saat ini.</p>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach($antreanMasuk as $a)
                            <li class="p-3.5 sm:px-5 sm:py-3.5">
                                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <span class="ui-badge ui-badge-warning">Surat masuk</span>
                                            <span class="truncate text-[11px] text-slate-400">{{ $a->statusSurat?->nama ?? '—' }}</span>
                                        </div>
                                        <p class="mt-1.5 truncate text-sm font-semibold text-slate-900">{{ $a->perihal }}</p>
                                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $a->nomor_surat }} · {{ $a->pengirim }}</p>
                                    </div>
                                    <a href="{{ route('panel.'.$panel.'.resource.show', ['surat-masuk', $a->id]) }}" class="ui-btn ui-btn-primary ui-btn-sm w-full sm:w-auto">
                                        Tinjau naskah
                                    </a>
                                </div>
                            </li>
                        @endforeach

                        @foreach($antreanKeluar as $a)
                            <li class="p-3.5 sm:px-5 sm:py-3.5">
                                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <span class="ui-badge ui-badge-info">Surat keluar</span>
                                            <span class="truncate text-[11px] text-slate-400">menunggu TTE</span>
                                        </div>
                                        <p class="mt-1.5 truncate text-sm font-semibold text-slate-900">{{ $a->perihal }}</p>
                                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $a->nomor_surat }} · tujuan {{ $a->tujuan }}</p>
                                    </div>
                                    <a href="{{ route('panel.'.$panel.'.resource.show', ['surat-keluar', $a->id]) }}" class="ui-btn ui-btn-success ui-btn-sm w-full sm:w-auto">
                                        Tanda tangani
                                    </a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Surat masuk terbaru --}}
            <section class="ui-card">
                <header class="ui-card-head">
                    <div>
                        <h2 class="ui-card-title">Surat masuk untuk saya</h2>
                        <p class="ui-card-subtitle">5 naskah terbaru yang ditujukan kepada Anda.</p>
                    </div>
                    <a href="{{ route('panel.'.$panel.'.resource.index', 'surat-masuk') }}" class="ui-link text-xs">Lihat semua</a>
                </header>
                @forelse($terbaru as $s)
                    <a href="{{ route('panel.'.$panel.'.resource.show', ['surat-masuk', $s->id]) }}" class="ui-list-row hover:bg-slate-50">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ $s->perihal }}</p>
                            <p class="mt-0.5 truncate text-xs text-slate-500">{{ $s->nomor_surat }} · {{ $s->pengirim }}</p>
                        </div>
                        <span class="ui-badge shrink-0">{{ $s->statusSurat->nama ?? 'Draft' }}</span>
                    </a>
                @empty
                    <div class="ui-empty">
                        <span class="ui-empty-icon">
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859"/></svg>
                        </span>
                        <p class="ui-empty-title">Belum ada surat masuk</p>
                        <p class="ui-empty-text">Surat yang ditujukan kepada Anda akan tampil di sini.</p>
                    </div>
                @endforelse
            </section>
        </div>

        {{-- Kolom samping --}}
        <div class="flex flex-col gap-3.5 lg:col-span-4 lg:gap-4">
            <section class="ui-card">
                <header class="ui-card-head">
                    <h2 class="ui-card-title">Agenda hari ini</h2>
                    <a href="{{ route('panel.'.$panel.'.kalender') }}" class="ui-link text-xs">Kalender</a>
                </header>
                @forelse($agendaHariIni ?? [] as $a)
                    <div class="ui-list-row">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ $a->title }}</p>
                            <p class="mt-0.5 truncate text-xs text-slate-500">{{ $a->start_time->format('H:i') }} · {{ $a->location ?: 'tanpa lokasi' }}</p>
                        </div>
                        <span class="ui-badge {{ $a->status === 'Selesai' ? 'ui-badge-success' : 'ui-badge-info' }}">{{ $a->status }}</span>
                    </div>
                @empty
                    <div class="px-4 py-8 text-center">
                        <p class="text-sm font-semibold text-slate-700">Tidak ada agenda hari ini</p>
                        <a href="{{ route('panel.'.$panel.'.resource.create', 'splaner') }}" class="ui-link mt-1 inline-block text-xs">Tambah agenda</a>
                    </div>
                @endforelse
            </section>

            <section class="ui-card">
                <header class="ui-card-head">
                    <h2 class="ui-card-title">Notifikasi terbaru</h2>
                    <a href="{{ route('panel.'.$panel.'.notifikasi') }}" class="ui-link text-xs">Semua</a>
                </header>
                @forelse($notifikasi ?? [] as $n)
                    <div class="px-4 py-3 {{ $n->read_at ? '' : 'bg-blue-50/40' }}">
                        <p class="truncate text-[13px] font-semibold text-slate-800">{{ $n->data['title'] ?? '' }}</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-slate-500">{!! \App\Support\Notify::teksAman($n->data['body'] ?? '') !!}</p>
                    </div>
                @empty
                    <div class="px-4 py-8 text-center text-xs text-slate-500">Belum ada notifikasi.</div>
                @endforelse
            </section>
        </div>
    </div>
</div>
@endsection
