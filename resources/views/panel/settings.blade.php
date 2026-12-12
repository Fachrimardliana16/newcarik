@extends('layouts.panel', ['title' => 'Pengaturan Perusahaan'])
@section('content')
    <form class="rb-form" method="POST" action="{{ route('panel.'.request()->attributes->get('carik.panel', 'admin').'.settings.update') }}"
          class="max-w-2xl space-y-4 rounded-xl bg-white shadow-sm p-5">
        @csrf
        @method('PUT')

        @php
            $fields = [
                'company_name' => ['Nama Instansi', 'text', true],
                'company_address' => ['Alamat', 'text', false],
                'company_phone' => ['Telepon', 'text', false],
                'company_email' => ['Email', 'email', false],
                'primary_color' => ['Warna Aksen', 'text', false],
            ];
        @endphp

        @foreach($fields as $key => [$label, $type, $required])
            <div>
                <label for="{{ $key }}" class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</label>
                <input id="{{ $key }}" name="{{ $key }}" type="{{ $type }}"
                       value="{{ old($key, $values[$key] ?? '') }}" @required($required)
                       class="min-h-11 w-full rounded-xl bg-white px-4 text-sm shadow-sm outline-none focus:ring-2 focus:ring-[#1E40AF]/30">
                @error($key) <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
            </div>
        @endforeach

        <button class="min-h-11 rounded-xl bg-[#1E40AF] px-5 text-sm font-bold text-white shadow-sm hover:bg-blue-800">Simpan Pengaturan</button>
    </form>
@endsection
