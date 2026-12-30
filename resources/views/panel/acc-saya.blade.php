@extends('layouts.panel', ['title' => 'Menunggu ACC Saya', 'subtitle' => $jumlah > 0 ? $jumlah.' naskah menunggu tindakan Anda' : 'Tidak ada yang menunggu'])

@section('content')
    @if($jumlah === 0)
        <div class="ui-card ui-empty">
            <div class="mx-auto flex max-w-sm flex-col items-center">
                <div class="grid size-16 place-items-center rounded-full bg-emerald-50">
                    <svg class="size-8 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <p class="mt-4 text-sm font-bold text-slate-800">Meja Anda bersih</p>
                <p class="mt-1 text-xs leading-relaxed text-slate-500">
                    Tidak ada naskah yang menunggu persetujuan atau tanda tangan Anda saat ini.
                </p>
            </div>
        </div>
    @endif

    {{-- Surat masuk menunggu ACC --}}
    @if($masuk->isNotEmpty())
        <section class="mb-6">
            <h2 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-800">
                <span class="grid size-6 place-items-center rounded-full bg-amber-100 text-[11px] font-black text-amber-700">{{ $masuk->count() }}</span>
                Surat masuk menunggu persetujuan
            </h2>

            <div class="space-y-3">
                @foreach($masuk as $s)
                    <div class="flex flex-wrap items-center justify-between gap-3 ui-card p-4">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ $s->perihal }}</p>
                            <p class="truncate text-xs text-slate-500">
                                {{ $s->nomor_surat }} · {{ $s->pengirim }}
                                · {{ $s->tanggal_surat?->translatedFormat('d M Y') }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold uppercase text-amber-700">
                                {{ $s->statusSurat->nama ?? '—' }}
                            </span>

                            <a href="{{ route('panel.'.$panel.'.resource.show', ['resource' => 'surat-masuk', 'record' => $s->id]) }}"
                               class="ui-btn ui-btn-secondary ui-btn-sm">
                                Periksa
                            </a>

                            <form method="POST" action="{{ route('panel.'.$panel.'.approval.advance', $s->id) }}">
                                @csrf
                                <button class="ui-btn ui-btn-primary ui-btn-sm">
                                    Setujui
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Surat keluar menunggu tanda tangan --}}
    @if($keluar->isNotEmpty())
        <section>
            <h2 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-800">
                <span class="grid size-6 place-items-center rounded-full bg-blue-100 text-[11px] font-black text-[#1E40AF]">{{ $keluar->count() }}</span>
                Surat keluar menunggu tanda tangan
            </h2>

            <div class="space-y-3">
                @foreach($keluar as $s)
                    <div class="flex flex-wrap items-center justify-between gap-3 ui-card p-4">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ $s->perihal }}</p>
                            <p class="truncate text-xs text-slate-500">
                                {{ $s->nomor_surat }} · tujuan {{ $s->tujuan }}
                                · {{ $s->tanggal_surat?->translatedFormat('d M Y') }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold uppercase text-slate-600">
                                {{ $s->statusSurat->nama ?? $s->status }}
                            </span>

                            <a href="{{ route('panel.'.$panel.'.resource.show', ['resource' => 'surat-keluar', 'record' => $s->id]) }}"
                               class="ui-btn ui-btn-secondary ui-btn-sm">
                                Periksa
                            </a>

                            @if($s->penandatangan_id === auth()->id())
                                <form method="POST" action="{{ route('panel.'.$panel.'.approval.sign', $s->id) }}">
                                    @csrf
                                    <button class="ui-btn ui-btn-success ui-btn-sm">
                                        Tandatangani
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endsection
