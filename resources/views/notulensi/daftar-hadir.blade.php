@extends('layouts.publik')

@section('title', 'Daftar Hadir Rapat')

@section('content')
<div class="mx-auto w-full max-w-2xl px-4 py-8">

    <div class="rounded-2xl bg-white p-6 shadow-sm">
        <p class="text-[10px] font-bold uppercase tracking-[0.15em] text-slate-400">Daftar Hadir Rapat</p>
        <h1 class="mt-1 text-xl font-bold text-slate-900">{{ $notulensi->agenda }}</h1>

        <dl class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tanggal</dt>
                <dd class="text-slate-700">{{ \Illuminate\Support\Carbon::parse($notulensi->tanggal)->translatedFormat('d F Y') }}</dd>
            </div>
            <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tempat</dt>
                <dd class="text-slate-700">{{ $notulensi->tempat ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pimpinan Rapat</dt>
                <dd class="text-slate-700">{{ $notulensi->pimpinan_rapat ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Status</dt>
                <dd>
                    @if($notulensi->signed_at)
                        <span class="inline-block rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold uppercase text-emerald-700">Sudah ditandatangani</span>
                    @else
                        <span class="inline-block rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold uppercase text-amber-700">Belum ditandatangani</span>
                    @endif
                </dd>
            </div>
        </dl>

        @if($notulensi->signed_at)
            <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-600">
                Daftar hadir telah dikunci karena notulensi sudah ditandatangani secara elektronik.
            </p>
        @endif
    </div>

    @if(! $notulensi->signed_at)
        <form method="POST" action="{{ route('rapat.hadir.simpan', $notulensi->token_hadir) }}"
              class="mt-4 rounded-2xl bg-white p-6 shadow-sm">
            @csrf
            <h2 class="text-sm font-bold text-slate-800">Isi Kehadiran Anda</h2>
            <p class="mt-1 text-xs text-slate-500">Tulis nama lengkap seperti pada undangan rapat.</p>

            @if($errors->any())
                <div class="mt-3 rounded-lg bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="mt-4 space-y-3">
                <div>
                    <label for="nama" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Nama</label>
                    <input id="nama" name="nama" value="{{ old('nama', auth()->user()?->name) }}" required
                           class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/10">
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="jabatan" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Jabatan</label>
                        <input id="jabatan" name="jabatan" value="{{ old('jabatan') }}"
                               class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/10">
                    </div>
                    <div>
                        <label for="unit" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Unit</label>
                        <input id="unit" name="unit" value="{{ old('unit') }}"
                               class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/10">
                    </div>
                </div>
                <div>
                    <label for="kehadiran" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Kehadiran</label>
                    <select id="kehadiran" name="kehadiran" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                        <option value="hadir">Hadir</option>
                        <option value="izin">Izin</option>
                        <option value="tidak_hadir">Tidak hadir</option>
                    </select>
                </div>
            </div>

            <button type="submit"
                    class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-blue-800 px-5 text-sm font-semibold text-white hover:bg-blue-900">
                Kirim Kehadiran
            </button>
        </form>
    @endif

    <div class="mt-4 rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="text-sm font-bold text-slate-800">
            Peserta Tercatat <span class="text-slate-400">({{ $hadir->count() }})</span>
        </h2>

        @forelse($hadir as $h)
            <div class="mt-2 flex items-start justify-between gap-3 border-b border-slate-100 pb-2 last:border-0">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-800">{{ $h->nama }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $h->jabatan ?: '—' }}{{ $h->unit ? ' · '.$h->unit : '' }}</p>
                </div>
                <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase
                    {{ $h->kehadiran === 'hadir' ? 'bg-emerald-50 text-emerald-700' : ($h->kehadiran === 'izin' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                    {{ str_replace('_', ' ', $h->kehadiran) }}
                </span>
            </div>
        @empty
            <p class="mt-3 text-sm text-slate-500">Belum ada peserta yang mengisi kehadiran.</p>
        @endforelse
    </div>

</div>
@endsection
