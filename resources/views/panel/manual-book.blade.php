@extends('layouts.panel', ['title' => 'Manual Book'])

@section('title', 'Manual Book')

@section('content')
    <div class="w-full max-w-3xl space-y-4">
        <div class="ui-card ui-card-pad">
            <h1 class="text-lg font-bold text-slate-800">Manual Book / Panduan Penggunaan</h1>
            <p class="mt-1 text-xs text-slate-500">Panduan langkah penggunaan aplikasi persuratan digital.</p>
        </div>

        @forelse($books as $book)
            <section class="ui-card ui-card-pad">
                <h2 class="text-base font-bold text-slate-800">{{ $book->title }}</h2>
                <div class="prose prose-sm mt-3 max-w-none text-sm leading-relaxed text-slate-700">
                    {!! \App\Support\HtmlAman::bersihkan($book->content) !!}
                </div>
            </section>
        @empty
            <div class="ui-card ui-empty text-sm text-slate-500">
                Belum ada isi manual book.
            </div>
        @endforelse
    </div>
@endsection
