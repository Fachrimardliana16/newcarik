@extends('layouts.panel', ['title' => $def['title'], 'subtitle' => $def['group'] ?? ''])

@section('actions')
    @if($resource === 'surat-keluar')
        <a href="{{ route('panel.'.$panel.'.export.surat-keluar') }}" class="ui-btn ui-btn-secondary ui-btn-sm">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
            Ekspor CSV
        </a>
    @endif

    @if($resource === 'buku-tamu')
        <a href="{{ route('panel.'.$panel.'.buku-tamu.impor') }}" class="ui-btn ui-btn-secondary ui-btn-sm">
            Impor CSV
        </a>
    @endif

    @if($resource !== 'disposisi')
        @can('create', $def['model'])
            <a href="{{ route("panel.$panel.resource.create", $resource) }}" class="rb-desktop-only ui-btn ui-btn-primary ui-btn-sm">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Tambah {{ strtolower($def['title']) }}
            </a>
        @endcan
    @endif
@endsection

@section('content')
@php
    $filterKeys = ['status', 'dari', 'sampai', 'disposisi', 'sifat', 'kategori', 'sifat_arsip', 'klasifikasi_arsip_id'];
    $filterAktif = collect($filterKeys)->contains(fn ($k) => request()->filled($k));
    $filterChips = [];
    foreach ([
        'status' => $statusLabel ?? 'Status',
        'disposisi' => 'Disposisi',
        'sifat' => 'Sifat',
        'kategori' => 'Kategori',
        'sifat_arsip' => 'Sifat Arsip',
        'klasifikasi_arsip_id' => 'Klasifikasi',
        'dari' => 'Dari',
        'sampai' => 'Sampai',
    ] as $fk => $flabel) {
        if (! request()->filled($fk)) continue;
        $fv = request($fk);
        if ($fk === 'klasifikasi_arsip_id') { $fv = ($filterKlasifikasi ?? [])[$fv] ?? $fv; }
        if ($fk === 'disposisi') { $fv = $fv === 'sudah' ? 'Sudah' : 'Belum'; }
        $filterChips[] = ['key' => $fk, 'label' => $flabel, 'value' => $fv];
    }
    $toneBadge = function ($value) {
        $v = mb_strtolower((string) $value);
        if (str_contains($v, 'tolak') || str_contains($v, 'revisi') || str_contains($v, 'batal') || str_contains($v, 'musnah') || str_contains($v, 'dikembalikan')) return 'ui-badge-danger';
        if (str_contains($v, 'selesai') || str_contains($v, 'disetujui') || str_contains($v, 'approved') || str_contains($v, 'signed') || str_contains($v, 'terkirim') || str_contains($v, 'aktif') || str_contains($v, 'diterima') || str_contains($v, 'hadir')) return 'ui-badge-success';
        if (str_contains($v, 'menunggu') || str_contains($v, 'pending') || str_contains($v, 'draft') || str_contains($v, 'diajukan') || str_contains($v, 'proses') || str_contains($v, 'didposisi') || str_contains($v, 'usul') || str_contains($v, 'izin') || str_contains($v, 'diarsipkan')) return 'ui-badge-warning';
        return 'ui-badge-info';
    };
@endphp

<div class="ui-page">
    @if(! empty($statCards))
        <section aria-label="Ringkasan {{ strtolower($def['title']) }}" class="grid grid-cols-3 gap-2 sm:gap-3">
            @foreach($statCards as $card)
                <div class="ui-stat ui-stat-compact" data-tone="{{ $card['tone'] ?? 'slate' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="ui-stat-label truncate">{{ $card['label'] }}</p>
                            <p class="ui-stat-value">{{ $card['value'] }}</p>
                        </div>
                        <span class="ui-stat-icon">
                            <svg class="size-[17px]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $card['icon'] ?? \App\Support\PanelMenu::icon('status-surat') }}"/></svg>
                        </span>
                    </div>
                    @if(! empty($card['hint']))
                        <p class="ui-stat-hint truncate">{{ $card['hint'] }}</p>
                    @endif
                </div>
            @endforeach
        </section>
    @endif

    {{-- Toolbar daftar & filter --}}
    <div x-data="{ bukaFilter: {{ $filterAktif ? 'true' : 'false' }} }">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <button type="button" @click="bukaFilter = !bukaFilter" :aria-expanded="bukaFilter"
                    class="ui-btn ui-btn-secondary ui-btn-sm {{ $filterAktif ? '!border-blue-300 !bg-blue-50 !text-[#1E40AF]' : '' }}">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 0 1-.659 1.591l-5.432 5.432a2.25 2.25 0 0 0-.659 1.591v2.927a2.25 2.25 0 0 1-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 0 0-.659-1.591L3.659 7.409A2.25 2.25 0 0 1 3 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0 1 12 3Z"/></svg>
                Filter
                @if($filterAktif)
                    <span class="rounded-full bg-[#1E40AF] px-1.5 py-0.5 text-[9px] font-bold text-white">aktif</span>
                @endif
            </button>

            <div class="flex items-center gap-2">
                @if($filterAktif)
                    <a href="{{ url()->current() }}" class="ui-link text-xs">Reset</a>
                @endif
                <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-1.5">
                    @foreach(array_merge(['q'], $filterKeys) as $k)
                        @if(request()->filled($k))
                            <input type="hidden" name="{{ $k }}" value="{{ request($k) }}">
                        @endif
                    @endforeach
                    <select name="per_page" onchange="this.form.submit()" aria-label="Jumlah data per halaman"
                            class="ui-select !min-h-[36px] !w-auto !rounded-lg !py-1 !pl-2.5 !pr-8 !text-xs">
                        @foreach([10, 25, 50, 100] as $n)
                            <option value="{{ $n }}" @selected(($perPage ?? 20) === $n)>{{ $n }} / hal</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        @if($filterChips !== [])
            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-medium text-slate-500">Filter aktif:</span>
                @foreach($filterChips as $chip)
                    <a href="{{ url()->current().'?'.http_build_query(request()->except($chip['key'])) }}"
                       class="ui-badge ui-badge-info gap-1.5 hover:bg-blue-100" title="Hapus filter {{ $chip['label'] }}">
                        {{ $chip['label'] }}: {{ $chip['value'] }}
                        <svg class="size-3" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M6 18 18 6M6 6l12 12"/></svg>
                    </a>
                @endforeach
            </div>
        @endif

        <form method="GET" x-show="bukaFilter" x-cloak
              class="rb-form ui-card mt-2.5 grid grid-cols-1 gap-3 p-3.5 sm:grid-cols-2 lg:grid-cols-4 lg:p-4">
            @if(request('q'))
                <input type="hidden" name="q" value="{{ request('q') }}">
            @endif
            @if(request('per_page'))
                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            @endif

            @if($resource === 'surat-masuk')
                <div>
                    <label for="f-disposisi">Status Disposisi</label>
                    <select id="f-disposisi" name="disposisi" class="ui-select">
                        <option value="">Semua</option>
                        <option value="sudah" @selected(request('disposisi') === 'sudah')>Sudah Disposisi</option>
                        <option value="belum" @selected(request('disposisi') === 'belum')>Belum Disposisi</option>
                    </select>
                </div>
            @endif

            @if(in_array($resource, ['surat-masuk', 'surat-keluar']))
                <div>
                    <label for="f-sifat">Sifat</label>
                    <select id="f-sifat" name="sifat" class="ui-select">
                        <option value="">Semua</option>
                        @foreach(['Biasa', 'Segera', 'Sangat Segera', 'Rahasia'] as $sf)
                            <option value="{{ $sf }}" @selected(request('sifat') === $sf)>{{ $sf }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if(! empty($filterStatus))
                <div>
                    <label for="f-status">{{ $statusLabel ?? 'Status' }}</label>
                    <select id="f-status" name="status" class="ui-select">
                        <option value="">Semua</option>
                        @foreach($filterStatus as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if(! empty($filterKategori))
                <div>
                    <label for="f-kategori">Kategori Arsip</label>
                    <select id="f-kategori" name="kategori" class="ui-select">
                        <option value="">Semua kategori</option>
                        @foreach($filterKategori as $kat)
                            <option value="{{ $kat }}" @selected(request('kategori') === $kat)>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if(! empty($filterSifatArsip))
                <div>
                    <label for="f-sifat-arsip">Sifat Arsip</label>
                    <select id="f-sifat-arsip" name="sifat_arsip" class="ui-select">
                        <option value="">Semua sifat</option>
                        @foreach($filterSifatArsip as $sa)
                            <option value="{{ $sa }}" @selected(request('sifat_arsip') === $sa)>{{ $sa }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if(! empty($filterKlasifikasi))
                <div>
                    <label for="f-klasifikasi">Klasifikasi Arsip</label>
                    <select id="f-klasifikasi" name="klasifikasi_arsip_id" class="ui-select">
                        <option value="">Semua klasifikasi</option>
                        @foreach($filterKlasifikasi as $kid => $klabel)
                            <option value="{{ $kid }}" @selected((string) request('klasifikasi_arsip_id') === (string) $kid)>{{ $klabel }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label for="f-dari">Dari tanggal</label>
                <input id="f-dari" type="date" name="dari" value="{{ request('dari') }}" class="ui-input">
            </div>
            <div>
                <label for="f-sampai">Sampai tanggal</label>
                <input id="f-sampai" type="date" name="sampai" value="{{ request('sampai') }}" class="ui-input">
            </div>

            <div class="flex gap-2 sm:col-span-2 lg:col-span-5">
                <button class="ui-btn ui-btn-primary ui-btn-sm flex-1 sm:flex-none">Terapkan filter</button>
                @if($filterAktif)
                    <a href="{{ url()->current() }}" class="ui-btn ui-btn-secondary ui-btn-sm flex-1 sm:flex-none">Bersihkan</a>
                @endif
            </div>
        </form>
    </div>

    {{-- MOBILE: daftar kartu --}}
    <div class="space-y-2.5 md:hidden">
        @forelse($rows as $row)
            @php
                $kolom = collect($def['columns']);
                $utama = $kolom->keys()->first();
                $badgeKey = $kolom->keys()->first(fn ($k) => (($kolom[$k][1] ?? 'text') === 'badge'));
                $lain = $kolom->except([$utama, $badgeKey])->take(3);
            @endphp

            <a href="{{ route("panel.$panel.resource.show", [$resource, $row->id]) }}"
               class="ui-card block p-3.5 active:bg-slate-50">
                <div class="flex items-start justify-between gap-2.5">
                    <p class="min-w-0 flex-1 text-sm font-bold leading-snug text-slate-900">
                        {{ data_get($row, $utama) ?? '—' }}
                    </p>
                    @if($badgeKey)
                        @php $bv = data_get($row, $badgeKey); @endphp
                        <span class="ui-badge {{ $toneBadge($bv) }} shrink-0">{{ $bv ?? '—' }}</span>
                    @endif
                </div>

                @if($lain->isNotEmpty())
                    <dl class="mt-2.5 grid grid-cols-2 gap-x-3 gap-y-1.5 border-t border-slate-100 pt-2.5">
                        @foreach($lain as $path => $col)
                            @php
                                [$label, $type] = is_array($col) ? [$col[0], $col[1] ?? 'text'] : [$col, 'text'];
                                $v = data_get($row, $path);
                                $tampil = $type === 'datetime' && $v ? \Illuminate\Support\Carbon::parse($v)->translatedFormat('d M Y H:i') : ($type === 'date' && $v ? \Illuminate\Support\Carbon::parse($v)->translatedFormat('d M Y') : $v);
                            @endphp
                            <div class="min-w-0">
                                <dt class="truncate text-[10px] font-medium text-slate-400">{{ $label }}</dt>
                                <dd class="truncate text-xs font-medium text-slate-600">{{ $tampil ?? '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </a>
        @empty
            <div class="ui-card ui-empty">
                <span class="ui-empty-icon">
                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                </span>
                <p class="ui-empty-title">Belum ada {{ strtolower($def['title']) }}</p>
                <p class="ui-empty-text">
                    @if($filterAktif)
                        Tidak ada data yang cocok dengan filter. Coba bersihkan filter atau ubah tanggal.
                    @else
                        Data yang Anda tambahkan akan tampil di sini.
                    @endif
                </p>
                @if($filterAktif)
                    <a href="{{ url()->current() }}" class="ui-btn ui-btn-secondary ui-btn-sm mt-3">Bersihkan filter</a>
                @elseif($resource !== 'disposisi')
                    @can('create', $def['model'])
                        <a href="{{ route("panel.$panel.resource.create", $resource) }}" class="ui-btn ui-btn-primary ui-btn-sm mt-3">Tambah yang pertama</a>
                    @endcan
                @endif
            </div>
        @endforelse
    </div>

    {{-- DESKTOP/TABLET: tabel --}}
    <div class="ui-table-wrap hidden md:block">
        <table class="rb-table text-left text-sm">
            <thead>
                <tr>
                    @foreach($def['columns'] as $path => $col)
                        @php [$label, $type] = is_array($col) ? [$col[0], $col[1] ?? 'text'] : [$col, 'text']; @endphp
                        <th>{{ $label }}</th>
                    @endforeach
                    <th><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($def['columns'] as $path => $col)
                            @php [$label, $type] = is_array($col) ? [$col[0], $col[1] ?? 'text'] : [$col, 'text']; $value = data_get($row, $path); @endphp
                            <td class="text-[13px] text-slate-700">
                                @if($type === 'badge')
                                    <span class="ui-badge {{ $toneBadge($value) }}">{{ $value ?? '—' }}</span>
                                @elseif($type === 'date')
                                    <span class="whitespace-nowrap">{{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y') : '—' }}</span>
                                @elseif($type === 'datetime')
                                    <span class="whitespace-nowrap">{{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y H:i') : '—' }}</span>
                                @else
                                    <span class="block max-w-[18rem] truncate" title="{{ $value }}">{{ $value ?? '—' }}</span>
                                @endif
                            </td>
                        @endforeach
                        <td class="text-right">
                            <a href="{{ route("panel.$panel.resource.show", [$resource, $row->id]) }}"
                               class="ui-link inline-flex min-h-9 items-center gap-1 whitespace-nowrap text-xs">
                                Lihat
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($def['columns']) + 1 }}" class="p-0">
                            <div class="ui-empty">
                                <span class="ui-empty-icon">
                                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                                </span>
                                <p class="ui-empty-title">Belum ada {{ strtolower($def['title']) }}</p>
                                <p class="ui-empty-text">
                                    @if($filterAktif)
                                        Tidak ada data yang cocok dengan filter yang dipilih.
                                    @else
                                        Data yang Anda tambahkan akan muncul di sini.
                                    @endif
                                </p>
                                @if($filterAktif)
                                    <a href="{{ url()->current() }}" class="ui-btn ui-btn-secondary ui-btn-sm mt-3">Bersihkan filter</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $rows->links() }}</div>
</div>

@if($resource !== 'disposisi')
    @can('create', $def['model'])
        <a href="{{ route("panel.$panel.resource.create", $resource) }}" class="rb-fab md:hidden"
           aria-label="Tambah {{ strtolower($def['title']) }}">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
            <span>Tambah</span>
        </a>
    @endcan
@endif
@endsection
