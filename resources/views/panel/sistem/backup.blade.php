@extends('layouts.panel', ['title' => 'Backup & Pemulihan'])
@section('content')
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="rounded-xl bg-white shadow-sm p-5">
            <h2 class="text-sm font-bold">Jalankan backup</h2>
            <p class="mt-1 text-xs text-slate-500">Mencakup basis data dan berkas arsip. Disimpan di server, bukan diunduh ke peramban.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('panel.'.$panel.'.sistem.backup.run') }}">
                    @csrf
                    <button class="min-h-11 rounded-xl bg-[#1E40AF] px-5 text-sm font-bold text-white shadow-sm hover:bg-blue-800">Backup sekarang</button>
                </form>
                <form method="POST" action="{{ route('panel.'.$panel.'.sistem.backup.clean') }}"
                      onsubmit="return confirm('Hapus backup lama sesuai kebijakan retensi?')">
                    @csrf
                    <button class="min-h-11 rounded-xl bg-rose-50 px-5 text-sm font-bold text-rose-600">Bersihkan yang lama</button>
                </form>
            </div>

            @error('backup') <p class="mt-3 rounded-xl bg-rose-50 p-3 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
        </section>

        <section class="rounded-xl bg-white shadow-sm p-5">
            <h2 class="text-sm font-bold">Backup terakhir</h2>
            <p class="mt-1 break-all text-[11px] text-slate-400">{{ $dir }}</p>

            <ul class="mt-3 divide-y divide-slate-100">
                @forelse($files as $f)
                    <li class="flex items-center justify-between gap-3 py-2">
                        <span class="min-w-0 break-all text-xs font-medium">{{ $f['nama'] }}</span>
                        <span class="shrink-0 text-[11px] text-slate-500">{{ $f['ukuran'] }} · {{ $f['waktu'] }}</span>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-slate-500">Belum ada berkas backup.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
