@extends('layouts.panel')

@section('content')
<div class="mx-auto w-full max-w-2xl">

    <div class="ui-card ui-card-pad sm:p-6">
        <p class="text-[10px] font-bold uppercase tracking-[0.15em] text-slate-400">Surat Masuk</p>
        <h2 class="mt-1 text-base font-bold text-slate-900">{{ $surat->perihal }}</h2>
        <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Nomor</dt>
                <dd class="text-slate-700">{{ $surat->nomor_surat }}</dd>
            </div>
            <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pengirim</dt>
                <dd class="text-slate-700">{{ $surat->pengirim }}</dd>
            </div>
            <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tanggal Surat</dt>
                <dd class="text-slate-700">{{ \Illuminate\Support\Carbon::parse($surat->tanggal_surat)->translatedFormat('d F Y') }}</dd>
            </div>
            <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Sifat</dt>
                <dd class="text-slate-700">{{ $surat->sifat }}</dd>
            </div>
        </dl>

        @if($surat->file_path)
            <a href="{{ route('file.download', ['path' => $surat->file_path]) }}"
               class="mt-4 inline-flex items-center gap-2 rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Unduh surat pindai
            </a>
        @endif
    </div>

    <form method="POST" action="{{ route('panel.'.$panel.'.surat-masuk.jadwalkan', $surat->id) }}"
          class="mt-4 ui-card ui-card-pad sm:p-6">
        @csrf

        <h3 class="text-sm font-bold text-slate-800">Jadikan Agenda Kalender</h3>
        <p class="mt-1 text-xs text-slate-500">
            Agenda ini akan tertaut ke surat aslinya, sehingga undangan tetap terlacak.
        </p>

        @if($errors->any())
            <div class="mt-3 rounded-lg bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="mt-4 space-y-3">
            <div>
                <label for="judul" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Nama Kegiatan</label>
                <input id="judul" name="judul" required
                       value="{{ old('judul', $surat->perihal) }}"
                       class="ui-input">
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="mulai" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Mulai</label>
                    <input id="mulai" name="mulai" type="datetime-local" required
                           value="{{ old('mulai', \Illuminate\Support\Carbon::parse($surat->tanggal_surat)->format('Y-m-d\T09:00')) }}"
                           class="ui-input">
                </div>
                <div>
                    <label for="selesai" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Selesai</label>
                    <input id="selesai" name="selesai" type="datetime-local" value="{{ old('selesai') }}"
                           class="ui-input">
                </div>
            </div>

            <div>
                <label for="tempat" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Tempat</label>
                <input id="tempat" name="tempat" value="{{ old('tempat') }}"
                       class="ui-input">
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="prioritas" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Prioritas</label>
                    <select id="prioritas" name="prioritas" class="ui-select">
                        @foreach(['Normal' => 'Normal', 'Tinggi' => 'Tinggi', 'Mendesak' => 'Mendesak', 'Rendah' => 'Rendah'] as $v => $l)
                            <option value="{{ $v }}" @selected(old('prioritas', 'Normal') === $v)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Kategori</label>
                    <input value="Undangan" class="ui-input" disabled>
                </div>
            </div>

            <div>
                <label for="keterangan" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Keterangan</label>
                <textarea id="keterangan" name="keterangan" rows="3"
                          class="ui-textarea">{{ old('keterangan', $surat->isi_ringkas) }}</textarea>
            </div>
        </div>

        <div class="mt-5 flex flex-wrap gap-2">
            <button type="submit"
                    class="ui-btn ui-btn-primary">
                Simpan ke Kalender
            </button>
            <a href="{{ url()->previous() }}"
               class="ui-btn ui-btn-secondary">
                Batal
            </a>
        </div>
    </form>

</div>
@endsection
