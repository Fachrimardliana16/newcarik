@extends('layouts.panel', ['title' => 'Notifikasi'])
@section('content')
    <div class="mb-4 flex gap-2">
        <form method="POST" action="{{ route('panel.'.$panel.'.notifikasi.read-all') }}">
            @csrf
            <button class="min-h-11 rounded-xl bg-[#1E40AF] px-5 text-sm font-bold text-white shadow-sm hover:bg-blue-800">Tandai semua terbaca</button>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl bg-white shadow-sm">
        <ul class="divide-y divide-slate-100">
            @forelse($items as $n)
                <li class="px-5 py-4 {{ $n->read_at ? '' : 'bg-amber-50/50' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold {{ $n->read_at ? 'text-slate-500' : 'text-slate-900' }}">
                                {{ $n->data['title'] ?? '(tanpa judul)' }}
                            </p>
                            @if(!empty($n->data['body']))
                                <p class="mt-0.5 text-sm text-slate-600">{{ $n->data['body'] }}</p>
                            @endif
                            <p class="mt-1 text-[11px] uppercase tracking-wide text-slate-400">
                                {{ $n->created_at?->translatedFormat('d M Y H:i') }}
                            </p>
                        </div>

                        @if(!empty($n->data['url']))
                            <a href="{{ $n->data['url'] }}"
                               class="shrink-0 self-center rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                Buka
                            </a>
                        @endif
                    </div>
                </li>
            @empty
                <li class="px-5 py-10 text-center text-sm text-slate-500">Belum ada notifikasi.</li>
            @endforelse
        </ul>
    </div>

    <div class="mt-4">{{ $items->links() }}</div>
@endsection
