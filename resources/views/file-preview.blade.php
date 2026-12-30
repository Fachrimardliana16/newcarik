@extends('layouts.publik')

@section('title', 'Pratinjau Dokumen')

@section('content')
<div class="mx-auto w-full max-w-4xl px-4 py-6 sm:py-8">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] font-semibold text-slate-500">Pratinjau dokumen</p>
            <h1 class="mt-0.5 break-words text-lg font-extrabold tracking-tight text-slate-900 sm:text-xl">{{ $nama }}</h1>
            <p class="mt-1 text-xs text-slate-500">{{ $mime }} · {{ number_format($ukuran / 1024, 1) }} KB</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ $downloadUrl }}" class="ui-btn ui-btn-primary ui-btn-sm">Unduh berkas</a>
            <a href="{{ url()->previous() }}" class="ui-btn ui-btn-secondary ui-btn-sm">Kembali</a>
        </div>
    </div>

    <div class="ui-card overflow-hidden">
        @if($jenis === 'pdf' && $rawUrl)
            <iframe src="{{ $rawUrl }}#toolbar=0&navpanes=0" title="Pratinjau {{ $nama }}"
                    class="h-[72vh] min-h-[420px] w-full bg-slate-100"></iframe>
        @elseif($jenis === 'image' && $rawUrl)
            <div class="grid min-h-[320px] place-items-center bg-slate-50 p-4">
                <img src="{{ $rawUrl }}" alt="Pratinjau {{ $nama }}" class="max-h-[72vh] w-auto max-w-full rounded-lg object-contain">
            </div>
        @elseif($jenis === 'docx' && $docxHtml)
            <div class="border-b border-slate-100 bg-slate-50 px-4 py-2.5 text-[11px] font-medium text-slate-500">
                Pratinjau HTML dari dokumen DOCX — tampilan dapat berbeda dari tata letak Word.
            </div>
            <article class="docx-preview mx-auto max-w-3xl p-5 text-sm leading-relaxed text-slate-800 sm:p-8">
                {!! $docxHtml !!}
            </article>
        @else
            <div class="ui-empty">
                <span class="ui-empty-icon">
                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                </span>
                <p class="ui-empty-title">Pratinjau tidak tersedia untuk jenis berkas ini</p>
                <p class="ui-empty-text">Berkas bertipe {{ $mime }} tidak dapat ditampilkan langsung sebagai HTML. Silakan unduh berkas untuk membukanya.</p>
                <a href="{{ $downloadUrl }}" class="ui-btn ui-btn-primary mt-4">Unduh berkas</a>
            </div>
        @endif
    </div>
</div>
@endsection
