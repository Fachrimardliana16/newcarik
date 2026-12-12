@extends('layouts.panel', ['title' => 'Atur Peran', 'subtitle' => $role->name])

@section('actions')
    <a href="{{ route('panel.superadmin.peran.index') }}"
       class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
        Kembali
    </a>
@endsection

@section('content')
    <div class="grid gap-5 lg:grid-cols-3">
        {{-- Akses panel --}}
        <form class="rb-form" method="POST" action="{{ route('panel.superadmin.peran.panel', $role->id) }}"
              class="rounded-xl bg-white p-5 shadow-sm lg:col-span-1">
            @csrf @method('PUT')
            <h2 class="text-sm font-bold text-slate-800">Akses Panel</h2>
            <p class="mt-1 text-xs text-slate-500">Panel mana yang boleh dibuka peran ini.</p>

            <div class="mt-4 space-y-2">
                @foreach(['superadmin' => 'Super Admin', 'admin' => 'Admin', 'app' => 'Aplikasi (petugas)'] as $pn => $label)
                    <label class="flex min-h-11 items-center gap-3 rounded-lg border border-slate-200 px-3 text-sm hover:bg-slate-50">
                        <input type="checkbox" name="panels[]" value="{{ $pn }}"
                               @checked(in_array($pn, $role->panel_access ?? [], true))
                               class="size-4 rounded border-slate-300 text-[#1E40AF]">
                        <span class="font-medium text-slate-700">{{ $label }}</span>
                        <span class="ml-auto text-[10px] uppercase tracking-wide text-slate-400">{{ $pn }}</span>
                    </label>
                @endforeach
            </div>

            <button class="mt-4 w-full rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-900">
                Simpan akses panel
            </button>
        </form>

        {{-- Izin --}}
        <form class="rb-form" method="POST" action="{{ route('panel.superadmin.peran.update', $role->id) }}"
              class="rounded-xl bg-white p-5 shadow-sm lg:col-span-2">
            @csrf @method('PUT')

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Izin</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Centang yang diizinkan. {{ count($assigned[$role->id] ?? []) }} dari {{ $totalIzin }} izin terpasang.
                    </p>
                </div>

                <div class="flex gap-2">
                    <button type="button"
                            onclick="document.querySelectorAll('.izin-cb').forEach(c => c.checked = true)"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                        Pilih semua
                    </button>
                    <button type="button"
                            onclick="document.querySelectorAll('.izin-cb').forEach(c => c.checked = false)"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                        Kosongkan
                    </button>
                </div>
            </div>

            <div class="mt-4 divide-y divide-slate-100">
                @foreach($permissions as $subject => $items)
                    @php
                        $terpasang = collect($items)->filter(fn ($p) => in_array($p->id, $assigned[$role->id] ?? [], true))->count();
                    @endphp

                    <details class="group py-2" {{ $terpasang > 0 ? 'open' : '' }}>
                        <summary class="flex cursor-pointer list-none items-center gap-2 py-2">
                            <svg class="size-4 shrink-0 text-slate-400 transition group-open:rotate-90" fill="none"
                                 viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                            <span class="text-sm font-semibold text-slate-800">{{ $subject }}</span>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">
                                {{ $terpasang }}/{{ count($items) }}
                            </span>
                        </summary>

                        <div class="ml-6 grid gap-1.5 pb-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach($items as $perm)
                                @php $aksi = str($perm->name)->before('_')->toString(); @endphp
                                <label class="flex min-h-9 cursor-pointer items-center gap-2 rounded-lg px-2 text-xs text-slate-700 hover:bg-slate-50">
                                    <input type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                           @checked(in_array($perm->id, $assigned[$role->id] ?? [], true))
                                           class="izin-cb size-4 rounded border-slate-300 text-[#1E40AF]">
                                    {{ $aksi }}
                                </label>
                            @endforeach
                        </div>
                    </details>
                @endforeach
            </div>

            <button class="mt-4 w-full rounded-lg bg-blue-800 px-4 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-blue-900 sm:w-auto sm:px-6">
                Simpan izin
            </button>
        </form>
    </div>
@endsection
