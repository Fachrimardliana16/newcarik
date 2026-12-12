@extends('layouts.panel', ['title' => 'Exception Log', 'subtitle' => 'Kesalahan terakhir pada aplikasi'])

@section('actions')
    <a href="{{ route('panel.superadmin.exception') }}"
       class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
        Segarkan
    </a>
    <form method="POST" action="{{ route('panel.superadmin.exception.clear') }}"
          onsubmit="return confirm('Kosongkan seluruh isi berkas log?')">
        @csrf @method('DELETE')
        <button class="inline-flex items-center rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-rose-700">
            Bersihkan log
        </button>
    </form>
@endsection

@section('content')
    {{-- Ringkasan --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($info as $k => $v)
            <div class="rounded-xl bg-white px-4 py-3 shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $k }}</p>
                <p class="mt-0.5 truncate text-sm font-semibold text-slate-800" title="{{ $v }}">{{ $v }}</p>
            </div>
        @endforeach
    </div>

    {{-- Filter --}}
    <form method="GET" class="mb-5 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm">
        <div class="min-w-0 flex-1">
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">Cari pesan</label>
            <input type="search" name="q" value="{{ $cari }}" placeholder="mis. sqlite, route, timeout"
                   class="rb-input sm:max-w-xs">
        </div>

        <div>
            <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">Tingkat</label>
            <select name="tingkat" class="rb-select">
                <option value="">Semua</option>
                @foreach(['ERROR', 'CRITICAL', 'WARNING', 'EMERGENCY', 'ALERT', 'NOTICE'] as $t)
                    <option value="{{ $t }}" @selected(strcasecmp($tingkat, $t) === 0)>
                        {{ $t }}@if(isset($hitungan[$t])) ({{ $hitungan[$t] }})@endif
                    </option>
                @endforeach
            </select>
        </div>

        <button class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-900">Terapkan</button>

        @if($cari !== '' || $tingkat !== '')
            <a href="{{ route('panel.superadmin.exception') }}" class="text-xs font-semibold text-slate-500 hover:text-rose-600">Reset</a>
        @endif
    </form>

    {{-- Daftar --}}
    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="rb-table text-left text-sm">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Tingkat</th>
                    <th>Pesan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $e)
                    <tr class="align-top">
                        <td class="whitespace-nowrap text-[12px] text-slate-500">{{ $e['waktu'] }}</td>
                        <td>
                            <span class="inline-block rounded-full px-2.5 py-1 text-[10px] font-bold uppercase
                                         {{ in_array($e['level'], ['ERROR', 'CRITICAL', 'EMERGENCY', 'ALERT'], true)
                                                ? 'bg-rose-50 text-rose-600'
                                                : 'bg-amber-50 text-amber-700' }}">
                                {{ $e['level'] }}
                            </span>
                        </td>
                        <td class="text-[13px] leading-relaxed text-slate-700">{{ $e['pesan'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-16 text-center">
                            <div class="mx-auto flex max-w-sm flex-col items-center">
                                <div class="grid size-16 place-items-center rounded-full bg-emerald-50">
                                    <svg class="size-8 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-bold text-slate-800">Tidak ada entri</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                    @if($cari !== '' || $tingkat !== '')
                                        Tidak ada entri yang cocok dengan filter. Coba longgarkan pencarian.
                                    @else
                                        Log bersih — tidak ada kesalahan yang tercatat.
                                    @endif
                                </p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $entries->links() }}</div>
@endsection
