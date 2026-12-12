@extends('layouts.panel', ['title' => 'Optimalisasi Sistem'])
@section('content')
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="rounded-xl bg-white shadow-sm p-5">
            <h2 class="text-sm font-bold">Lingkungan</h2>
            <dl class="mt-3 divide-y divide-slate-100">
                @foreach($info as $k => $v)
                    <div class="flex items-center justify-between gap-3 py-2">
                        <dt class="text-sm text-slate-500">{{ $k }}</dt>
                        <dd class="text-right text-sm font-semibold {{ str_contains((string) $v, 'AKTIF') ? 'text-rose-600' : 'text-slate-900' }}">{{ $v }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="rounded-xl bg-white shadow-sm p-5">
            <h2 class="text-sm font-bold">Isi Basis Data</h2>
            <dl class="mt-3 divide-y divide-slate-100">
                @foreach($jumlah as $k => $v)
                    <div class="flex items-center justify-between gap-3 py-2">
                        <dt class="text-sm text-slate-500">{{ $k }}</dt>
                        <dd class="text-sm font-black tabular-nums">{{ number_format($v) }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('panel.'.$panel.'.sistem.backup') }}"
                   class="inline-flex min-h-11 items-center rounded-xl bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm">Backup</a>
                <a href="{{ route('panel.'.$panel.'.sistem.api') }}"
                   class="inline-flex min-h-11 items-center rounded-xl bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm">Endpoint API</a>
            </div>

            <p class="mt-4 rounded-xl bg-slate-50 p-3 text-xs text-slate-600">
                Halaman ini hanya melaporkan kondisi. Perintah pemeliharaan
                (cache, antrean, backup) dijalankan dari server, bukan dari tombol web.
            </p>
        </section>
    </div>
@endsection
