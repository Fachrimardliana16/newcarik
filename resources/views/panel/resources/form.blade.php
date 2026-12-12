@extends('layouts.panel', ['title' => ($record ? 'Ubah ' : 'Tambah ').$def['title'], 'subtitle' => $def['group'] ?? ''])

@section('actions')
    <a href="{{ route("panel.$panel.resource.index", $resource) }}"
       class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
        Kembali
    </a>
@endsection

@section('content')
    @php
        $opsi = $opsi ?? [];
        $action = $record
            ? route("panel.$panel.resource.update", [$resource, $record->id])
            : route("panel.$panel.resource.store", $resource);

        $adaField = ! empty($def['fields']);
    @endphp

    <form method="POST" action="{{ $action }}" enctype="multipart/form-data"
          class="rb-form max-w-2xl rounded-xl bg-white p-5 shadow-sm sm:p-6">
        @csrf
        @if($record) @method('PUT') @endif

        @if(! $adaField)
            <div class="rounded-xl bg-slate-50 px-5 py-10 text-center">
                <p class="text-sm font-bold text-slate-800">Form ini belum punya isian</p>
                <p class="mt-1 text-xs text-slate-500">
                    Data {{ strtolower($def['title']) }} dikelola dari halaman daftar atau hasil impor.
                </p>
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2">
                @foreach($def['fields'] as $name => $f)
                    @php
                        [$label, $type, $rule] = [$f[0] ?? $name, $f[1] ?? 'text', $f[2] ?? 'nullable'];
                        $lebar = in_array($type, ['textarea', 'file'], true) ? 'sm:col-span-2' : '';
                        $nilai = old($name, $record?->{$name});
                        $nilai = $nilai instanceof \DateTimeInterface ? $nilai->format('Y-m-d') : $nilai;
                    @endphp

                    <div class="{{ $lebar }}">
                        <label for="f-{{ $name }}">{{ $label }}@if(str_contains($rule, 'required'))<span class="text-rose-500"> *</span>@endif</label>

                        @if($type === 'textarea')
                            <textarea id="f-{{ $name }}" name="{{ $name }}" rows="4"
                                      class="rb-textarea"
                                      placeholder="Tulis {{ strtolower($label) }}…">{{ $nilai }}</textarea>

                        @elseif($type === 'date')
                            <input id="f-{{ $name }}" type="date" name="{{ $name }}" value="{{ $nilai }}" class="rb-input">

                        @elseif($type === 'file')
                            <input id="f-{{ $name }}" type="file" name="{{ $name }}" class="rb-file">
                            @if($record?->file_path)
                                <p class="rb-help">Berkas tersimpan: <span class="font-semibold">{{ basename($record->file_path) }}</span></p>
                            @else
                                <p class="rb-help">PDF, JPG, atau PNG. Maksimal 10 MB.</p>
                            @endif

                        @elseif($type === 'hidden')
                            <input id="f-{{ $name }}" type="hidden" name="{{ $name }}" value="{{ $nilai }}">

                        @elseif(in_array($type, ['select', 'user', 'surat', 'klasifikasi', 'master'], true))
                            @php $daftar = $opsi[$name] ?? []; @endphp
                            <select id="f-{{ $name }}" name="{{ $name }}" class="rb-select">
                                @if(! str_contains($rule, 'required'))
                                    <option value="">— pilih —</option>
                                @endif
                                @foreach($daftar as $optValue => $optLabel)
                                    <option value="{{ $optValue }}" @selected((string) $nilai === (string) $optValue)>{{ $optLabel }}</option>
                                @endforeach
                            </select>

                        @else
                            <input id="f-{{ $name }}" type="text" name="{{ $name }}" value="{{ $nilai }}"
                                   class="rb-input" placeholder="{{ $label }}">
                        @endif

                        @error($name)
                            <p class="rb-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-5">
                <button class="inline-flex items-center rounded-lg bg-blue-800 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-blue-900">
                    {{ $record ? 'Simpan Perubahan' : 'Simpan' }}
                </button>
                <a href="{{ route("panel.$panel.resource.index", $resource) }}"
                   class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
                    Batal
                </a>
            </div>
        @endif
    </form>
@endsection
