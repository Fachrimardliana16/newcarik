@extends('layouts.panel', ['title' => 'Peran & Izin', 'subtitle' => 'Atur akses panel dan izin tiap peran'])

@section('content')
    {{-- Daftar peran: tabel biasa, satu baris per peran --}}
    <div class="overflow-hidden rounded-xl bg-white shadow-sm">
        <table class="rb-table text-left text-sm">
            <thead>
                <tr>
                    <th>Peran</th>
                    <th>Akses Panel</th>
                    <th>Jumlah Izin</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($roles as $role)
                    @php $jumlah = count($assigned[$role->id] ?? []); @endphp
                    <tr>
                        <td>
                            <p class="font-semibold text-slate-800">{{ $role->name }}</p>
                            <p class="text-xs text-slate-500">{{ $role->guard_name }}</p>
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                @forelse($role->panel_access ?? [] as $pn)
                                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase text-[#1E40AF]">{{ $pn }}</span>
                                @empty
                                    <span class="text-xs text-slate-400">tidak ada</span>
                                @endforelse
                            </div>
                        </td>
                        <td>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-700">{{ $jumlah }}</span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('panel.superadmin.peran.edit', $role->id) }}"
                               class="inline-flex items-center rounded-lg bg-blue-800 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-blue-900">
                                Atur
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
