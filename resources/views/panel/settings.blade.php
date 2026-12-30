@extends('layouts.panel', ['title' => 'Pengaturan Perusahaan', 'subtitle' => 'Identitas instansi yang tampil di aplikasi dan dokumen'])
@section('content')
    @php
        $panelId = request()->attributes->get('carik.panel', 'admin');
        $fields = [
            'company_name' => ['Nama Instansi', 'text', true, 'Nama lengkap instansi/perusahaan'],
            'company_address' => ['Alamat', 'text', false, 'Alamat kantor'],
            'company_phone' => ['Telepon', 'text', false, 'Nomor telepon'],
            'company_email' => ['Email', 'email', false, 'email@instansi.go.id'],
            'primary_color' => ['Warna Aksen (HEX)', 'text', false, '#1E40AF'],
        ];
    @endphp
    <div class="ui-page max-w-2xl">
        <form method="POST" action="{{ route('panel.'.$panelId.'.settings.update') }}" class="rb-form ui-card overflow-hidden">
            @csrf @method('PUT')
            <header class="ui-card-head">
                <div>
                    <h2 class="ui-card-title">Identitas instansi</h2>
                    <p class="ui-card-subtitle">Digunakan pada kop surat, halaman publik, dan tampilan aplikasi.</p>
                </div>
            </header>
            <div class="p-4 sm:p-5">
                <div class="ui-form-grid">
                    @foreach($fields as $key => [$label, $type, $required, $placeholder])
                        <div class="{{ in_array($key, ['company_name','company_address'], true) ? 'ui-span-2' : '' }}">
                            <label for="{{ $key }}">{{ $label }} @if($required)<span class="text-rose-500">*</span>@endif</label>
                            <input id="{{ $key }}" name="{{ $key }}" type="{{ $type }}"
                                   value="{{ old($key, $values[$key] ?? '') }}" placeholder="{{ $placeholder }}"
                                   class="ui-input" @required($required)>
                            @if($key === 'primary_color') <p class="ui-help">Format HEX, contoh #1E40AF.</p> @endif
                            @error($key) <p class="ui-error">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="border-t border-slate-100 bg-slate-50/70 p-3.5 sm:px-5">
                <button class="ui-btn ui-btn-primary">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
@endsection
