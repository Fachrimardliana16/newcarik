@extends('layouts.panel', ['title' => $def['title'], 'subtitle' => $def['group'] ?? ''])

@section('actions')
    @if(in_array($resource, ['surat-masuk', 'surat-keluar', 'splaner']))
        @php
            $ekspor = ['surat-masuk' => 'surat-masuk', 'surat-keluar' => 'surat-keluar', 'splaner' => 'splaner'][$resource];
        @endphp
        <a href="{{ route("panel.$panel.export.$ekspor") }}"
           class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
            Ekspor CSV
        </a>
    @endif

    @if($resource === 'buku-tamu')
        <a href="{{ route('panel.'.$panel.'.buku-tamu.impor') }}"
           class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
            Impor CSV
        </a>
    @endif

    <a href="{{ route("panel.$panel.resource.create", $resource) }}"
       class="inline-flex items-center rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-900">
        + Tambah
    </a>
@endsection

@section('content')
    {{-- Toolbar filter (tersembunyi sampai tombol Filter ditekan) --}}
    @php
        $filterAktif = request()->filled('status') || request()->filled('dari') || request()->filled('sampai');
        $punyaStatus = collect($def['columns'])->keys()->contains(fn ($k) => str_contains($k, 'status') || str_contains($k, 'tahap'));
    @endphp

    <div x-data="{ bukaFilter: {{ $filterAktif ? 'true' : 'false' }} }" class="mb-4">
        <div class="flex items-center justify-between gap-3">
            <button type="button" @click="bukaFilter = !bukaFilter"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
                <svg class="size-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 0 1-.659 1.591l-5.432 5.432a2.25 2.25 0 0 0-.659 1.591v2.927a2.25 2.25 0 0 1-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 0 0-.659-1.591L3.659 7.409A2.25 2.25 0 0 1 3 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0 1 12 3Z" /></svg>
                Filter
                @if($filterAktif)
                    <span class="rounded-full bg-blue-800 px-1.5 py-0.5 text-[10px] font-bold text-white">aktif</span>
                @endif
            </button>

            @if($filterAktif)
                <a href="{{ url()->current() }}" class="text-xs font-semibold text-slate-500 hover:text-rose-600">Hapus filter</a>
            @endif
        </div>

        <form method="GET" x-show="bukaFilter" x-cloak
              class="rb-form mt-3 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm">
            @if(request('q'))
                <input type="hidden" name="q" value="{{ request('q') }}">
            @endif

            @if($punyaStatus)
                <div>
                    <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">Tahap</label>
                    <select name="status" class="rb-select">
                        <option value="">Semua</option>
                        @foreach(\App\Models\StatusSurat::orderBy('urutan')->pluck('nama') as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">Dari tanggal</label>
                <input type="date" name="dari" value="{{ request('dari') }}" class="rb-input">
            </div>

            <div>
                <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">Sampai tanggal</label>
                <input type="date" name="sampai" value="{{ request('sampai') }}" class="rb-input">
            </div>

            <button class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-900">Terapkan</button>
        </form>
    </div>

    {{-- MOBILE: kartu, bukan tabel bergulir horizontal --}}
    <div class="space-y-3 md:hidden">
        @forelse($rows as $row)
            @php
                $kolom = collect($def['columns']);
                $utama = $kolom->keys()->first();
                $badgeKey = $kolom->keys()->first(fn ($k) => (($kolom[$k][1] ?? 'text') === 'badge'));
                $lain = $kolom->except([$utama, $badgeKey])->take(2);
            @endphp

            <a href="{{ route("panel.$panel.resource.show", [$resource, $row->id]) }}"
               class="block rounded-xl bg-white p-4 shadow-sm active:bg-slate-50">
                <div class="flex items-start justify-between gap-3">
                    <p class="min-w-0 flex-1 truncate text-sm font-bold text-slate-900">
                        {{ data_get($row, $utama) ?? '—' }}
                    </p>

                    @if($badgeKey)
                        @php $bv = data_get($row, $badgeKey); @endphp
                        <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold uppercase text-emerald-700">
                            {{ $bv ?? '—' }}
                        </span>
                    @endif
                </div>

                @foreach($lain as $path => $col)
                    @php
                        [$label, $type] = is_array($col) ? [$col[0], $col[1] ?? 'text'] : [$col, 'text'];
                        $v = data_get($row, $path);
                        $tampil = $type === 'date' && $v ? \Illuminate\Support\Carbon::parse($v)->translatedFormat('d M Y') : $v;
                    @endphp
                    <div class="mt-1 flex items-baseline gap-2 text-xs">
                        <span class="w-20 shrink-0 text-slate-400">{{ $label }}</span>
                        <span class="min-w-0 flex-1 truncate text-slate-600">{{ $tampil ?? '—' }}</span>
                    </div>
                @endforeach
            </a>
        @empty
            <div class="rounded-xl bg-white px-6 py-16 text-center shadow-sm">
                <div class="mx-auto flex max-w-sm flex-col items-center">
                    <div class="grid size-16 place-items-center rounded-full bg-slate-100">
                        <svg class="size-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                    </div>
                    <p class="mt-4 text-sm font-bold text-slate-800">Belum ada data {{ strtolower($def['title']) }}</p>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">Tekan <span class="font-semibold text-[#1E40AF]">+ Tambah</span> untuk mulai.</p>
                </div>
            </div>
        @endforelse
    </div>

    {{-- DESKTOP/TABLET: tabel --}}
    <div class="hidden overflow-x-auto rounded-xl bg-white shadow-sm md:block">
        <table class="rb-table text-left text-sm">
            <thead>
                <tr>
                    @foreach($def['columns'] as $path => $col)
                        @php [$label, $type] = is_array($col) ? [$col[0], $col[1] ?? 'text'] : [$col, 'text']; @endphp
                        <th>{{ $label }}</th>
                    @endforeach
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($def['columns'] as $path => $col)
                            @php [$label, $type] = is_array($col) ? [$col[0], $col[1] ?? 'text'] : [$col, 'text']; $value = data_get($row, $path); @endphp
                            <td class="text-[13px] text-slate-700">
                                @if($type === 'badge')
                                    @php
                                        $negatif = in_array(mb_strtolower((string) $value), ['ditolak', 'dibatalkan', 'revisi', 'menunggu'], true);
                                    @endphp
                                    <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide
                                                 {{ $negatif ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">
                                        {{ $value ?? '—' }}
                                    </span>
                                @elseif($type === 'date')
                                    <span class="whitespace-nowrap">{{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y') : '—' }}</span>
                                @else
                                    <span class="block truncate" title="{{ $value }}">{{ $value ?? '—' }}</span>
                                @endif
                            </td>
                        @endforeach
                        <td class="text-right">
                            <a href="{{ route("panel.$panel.resource.show", [$resource, $row->id]) }}"
                               class="inline-flex items-center gap-1 text-[13px] font-semibold text-[#1E40AF] hover:underline">
                                Lihat
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($def['columns']) + 1 }}" class="px-6 py-16 text-center">
                            <div class="mx-auto flex max-w-sm flex-col items-center">
                                <div class="grid size-16 place-items-center rounded-full bg-slate-100">
                                    <svg class="size-8 text-slate-400" fill="none" viewBox="0 0 24 24"
                                         stroke-width="1.4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-bold text-slate-800">Belum ada data {{ strtolower($def['title']) }}</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                    Data yang Anda tambahkan akan muncul di sini. Mulai dengan menekan tombol
                                    <span class="font-semibold text-[#1E40AF]">+ Tambah</span> di kanan atas.
                                </p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $rows->links() }}</div>
@endsection
