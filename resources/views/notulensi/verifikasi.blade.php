@extends('layouts.publik')

@section('title', 'Verifikasi Notulensi')

@section('content')
<div class="mx-auto w-full max-w-2xl px-4 py-8">

    @if(! $notulensi)
        <div class="rounded-2xl bg-white p-8 text-center shadow-sm">
            <p class="text-lg font-bold text-rose-700">Dokumen tidak ditemukan</p>
            <p class="mt-2 text-sm text-slate-600">Kode verifikasi tidak terdaftar pada sistem kami.</p>
        </div>
    @else
        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-[0.15em] text-slate-400">Verifikasi Tanda Tangan Elektronik</p>
            <h1 class="mt-1 text-xl font-bold text-slate-900">{{ $notulensi->agenda }}</h1>

            <div class="mt-4 rounded-xl px-4 py-4 {{ $sah ? 'bg-emerald-50' : 'bg-rose-50' }}">
                <p class="text-sm font-bold {{ $sah ? 'text-emerald-800' : 'text-rose-800' }}">
                    {{ $sah ? 'Dokumen SAH dan terverifikasi' : 'Tanda tangan TIDAK dapat diverifikasi' }}
                </p>
                <p class="mt-1 text-xs {{ $sah ? 'text-emerald-700' : 'text-rose-700' }}">
                    @if($sah)
                        Isi dokumen cocok dengan tanda tangan digital yang tersimpan.
                    @else
                        Isi dokumen telah berubah atau kunci penanda tangan tidak cocok.
                    @endif
                </p>
            </div>

            <dl class="mt-5 grid gap-2 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tanggal Rapat</dt>
                    <dd class="text-slate-700">{{ \Illuminate\Support\Carbon::parse($notulensi->tanggal)->translatedFormat('d F Y') }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tempat</dt>
                    <dd class="text-slate-700">{{ $notulensi->tempat ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Ditandatangani</dt>
                    <dd class="text-slate-700">{{ $notulensi->signed_at ? \Illuminate\Support\Carbon::parse($notulensi->signed_at)->translatedFormat('d F Y H:i') : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Oleh</dt>
                    <dd class="text-slate-700">{{ \App\Models\User::find($notulensi->signed_by)?->name ?? '—' }}</dd>
                </div>
            </dl>

            @if($notulensi->dokumentasi()->count())
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Dokumentasi Rapat</p>
                    <ul class="mt-2 space-y-1">
                        @foreach($notulensi->dokumentasi as $d)
                            <li class="flex items-center justify-between gap-2 text-sm">
                                <span class="truncate text-slate-700">{{ $d->nama_asli }}</span>
                                <span class="shrink-0 text-xs text-slate-400">{{ number_format(($d->ukuran ?? 0)/1024, 0) }} KB</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

</div>
@endsection
