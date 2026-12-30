@extends('layouts.panel', ['title' => ($record ? 'Ubah ' : 'Tambah ').$def['title'], 'subtitle' => $def['group'] ?? ''])

@section('actions')
    <a href="{{ route("panel.$panel.resource.index", $resource) }}" class="ui-btn ui-btn-secondary ui-btn-sm">
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
        Kembali ke daftar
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

<div class="ui-page">
    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_17rem] lg:items-start">
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="rb-form ui-card overflow-hidden">
            @csrf
            @if($record) @method('PUT') @endif

            <header class="ui-card-head !items-start !px-4 !py-4 sm:!px-5">
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-slate-900">{{ $record ? 'Ubah' : 'Tambah' }} {{ $def['title'] }}</h2>
                    <p class="ui-card-subtitle">Lengkapi kolom bertanda <span class="text-rose-500">*</span>. Perubahan tersimpan setelah tombol simpan ditekan.</p>
                </div>
            </header>

            <div class="p-4 sm:p-5">
                @if(! $adaField)
                    <div class="ui-empty">
                        <span class="ui-empty-icon">
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16.862 4.487l1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/></svg>
                        </span>
                        <p class="ui-empty-title">Form ini belum punya isian</p>
                        <p class="ui-empty-text">Data {{ strtolower($def['title']) }} dikelola dari halaman daftar atau hasil impor.</p>
                    </div>
                @else
                    <div class="ui-form-grid">
                        @foreach($def['fields'] as $name => $f)
                            @php
                                [$label, $type, $rule] = [$f[0] ?? $name, $f[1] ?? 'text', $f[2] ?? 'nullable'];
                                $lebar = in_array($type, ['textarea', 'file'], true) ? 'ui-span-2' : '';
                                $nilai = old($name, $record?->{$name});
                                if ($name === 'user_id' && $nilai === null) { $nilai = auth()->id(); }
                                $nilai = $nilai instanceof \DateTimeInterface
                                    ? $nilai->format($type === 'datetime' ? 'Y-m-d\TH:i' : 'Y-m-d')
                                    : $nilai;
                                $wajib = str_contains($rule, 'required');
                            @endphp

                            <div class="{{ $lebar }} min-w-0">
                                <label for="f-{{ $name }}">{{ $label }}@if($wajib)<span class="text-rose-500"> *</span>@endif</label>

                                @if($type === 'textarea')
                                    <textarea id="f-{{ $name }}" name="{{ $name }}" rows="4" class="ui-textarea"
                                              placeholder="Tulis {{ strtolower($label) }}…">{{ $nilai }}</textarea>

                                @elseif($type === 'date')
                                    <input id="f-{{ $name }}" type="date" name="{{ $name }}" value="{{ $nilai }}" class="ui-input">
                                @elseif($type === 'datetime')
                                    <input id="f-{{ $name }}" type="datetime-local" name="{{ $name }}" value="{{ $nilai }}" class="ui-input">

                                @elseif($type === 'file')
                                    @php
                                        $jenisFile = '';
                                        if (preg_match('/mimes:([a-z0-9,]+)/i', (string) $rule, $mm)) {
                                            $jenisFile = strtoupper(str_replace(',', ', ', $mm[1]));
                                        }
                                    @endphp
                                    <input id="f-{{ $name }}" type="file" name="{{ $name }}" class="ui-file">
                                    @if($record?->file_path)
                                        <p class="ui-help">Berkas tersimpan: <span class="font-semibold text-slate-700">{{ $record->original_name ?? basename($record->file_path) }}</span>. Pilih berkas baru untuk mengganti.</p>
                                    @else
                                        <p class="ui-help">{{ $jenisFile ?: 'PDF, JPG, atau PNG' }} · Maksimal 10 MB.</p>
                                    @endif

                                @elseif($type === 'hidden')
                                    <input id="f-{{ $name }}" type="hidden" name="{{ $name }}" value="{{ $nilai }}">

                                @elseif(in_array($type, ['select', 'user', 'surat', 'klasifikasi', 'master'], true))
                                    @php $daftar = $opsi[$name] ?? []; @endphp
                                    <select id="f-{{ $name }}" name="{{ $name }}" class="ui-select" @if($wajib) required @endif>
                                        @if(! $wajib)
                                            <option value="">— pilih {{ strtolower($label) }} —</option>
                                        @else
                                            <option value="" disabled @selected($nilai === null || $nilai === '')>Pilih {{ strtolower($label) }}</option>
                                        @endif
                                        @foreach($daftar as $optValue => $optLabel)
                                            <option value="{{ $optValue }}" @selected((string) $nilai === (string) $optValue)>{{ $optLabel }}</option>
                                        @endforeach
                                    </select>

                                @else
                                    <input id="f-{{ $name }}" type="text" name="{{ $name }}" value="{{ $nilai }}"
                                           class="ui-input" placeholder="{{ $label }}" @if($wajib) required @endif>
                                @endif

                                @error($name)
                                    <p class="ui-error">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach

                        @if($resource === 'surat-keluar' && ! empty($templateFields))
                            <div class="ui-span-2 space-y-3">
                                @foreach($templateFields as $tid => $tfields)
                                    @if(! empty($tfields))
                                        <div class="template-field-group hidden rounded-xl border border-blue-100 bg-blue-50/50 p-3.5 sm:p-4" data-template-id="{{ $tid }}">
                                            <p class="mb-2.5 text-xs font-bold text-[#1E40AF]">Isian template surat</p>
                                            <div class="ui-form-grid">
                                                @foreach($tfields as $tf)
                                                    @php
                                                        $tkey = $tf['key'] ?? '';
                                                        $tlabel = $tf['label'] ?? $tkey;
                                                        $tval = old('template_fields.'.$tkey, data_get($record?->data_template ?? [], $tkey, ''));
                                                    @endphp
                                                    @if($tkey !== '')
                                                        <div class="{{ strlen((string) $tlabel) > 32 ? 'ui-span-2' : '' }}">
                                                            <label for="tf-{{ $tid }}-{{ $tkey }}">{{ $tlabel }}</label>
                                                            <input id="tf-{{ $tid }}-{{ $tkey }}" type="text"
                                                                   name="template_fields[{{ $tkey }}]" value="{{ $tval }}" class="ui-input"
                                                                   placeholder="Isi {{ strtolower((string) $tlabel) }}…">
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                            <script>
                                (function () {
                                    const sel = document.getElementById('f-template_id');
                                    if (!sel) return;
                                    const sync = () => {
                                        document.querySelectorAll('.template-field-group').forEach((el) => {
                                            const aktif = el.dataset.templateId === sel.value;
                                            el.classList.toggle('hidden', !aktif);
                                            el.querySelectorAll('input,textarea,select').forEach((inp) => { inp.disabled = !aktif; });
                                        });
                                    };
                                    sel.addEventListener('change', sync);
                                    sync();
                                })();
                            </script>
                        @endif
                    </div>
                @endif
            </div>

            @if($adaField)
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/70 p-3.5 sm:flex-row sm:items-center sm:justify-end sm:px-5">
                    <a href="{{ route("panel.$panel.resource.index", $resource) }}" class="ui-btn ui-btn-secondary">Batal</a>
                    <button class="ui-btn ui-btn-primary">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 12.75l6 6 9-13.5"/></svg>
                        {{ $record ? 'Simpan Perubahan' : 'Simpan' }}
                    </button>
                </div>
            @endif
        </form>

        <aside class="space-y-3.5 lg:sticky lg:top-24">
            <div class="ui-card ui-card-pad">
                <h3 class="ui-section-title">Ringkasan</h3>
                @if($record)
                    <dl class="mt-3 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Dibuat</dt>
                            <dd class="font-semibold text-slate-700">{{ $record->created_at?->translatedFormat('d M Y H:i') ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Terakhir diubah</dt>
                            <dd class="font-semibold text-slate-700">{{ $record->updated_at?->translatedFormat('d M Y H:i') ?? '—' }}</dd>
                        </div>
                        @if(isset($record->status))
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Status</dt>
                                <dd class="ui-badge ui-badge-info">{{ $record->status }}</dd>
                            </div>
                        @endif
                    </dl>
                @else
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">
                        Anda membuat data baru {{ strtolower($def['title']) }}. Pastikan kolom wajib terisi agar dapat diproses dan diteruskan sesuai alur.
                    </p>
                @endif
            </div>

            <div class="ui-card ui-card-pad">
                <h3 class="ui-section-title">Tips pengisian</h3>
                <ul class="mt-2.5 space-y-2 text-xs leading-relaxed text-slate-500">
                    <li class="flex gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-blue-500"></span>Kolom bertanda <span class="font-semibold text-rose-500">*</span> wajib diisi.</li>
                    <li class="flex gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-blue-500"></span>Periksa kembali nomor, tanggal, dan tujuan sebelum menyimpan.</li>
                    @if($resource === 'surat-keluar')
                        <li class="flex gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-blue-500"></span>Pilih template surat untuk mengisi variabel otomatis dan menghasilkan DOCX.</li>
                    @endif
                </ul>
            </div>
        </aside>
    </div>
</div>
@endsection
