@extends('layouts.panel', ['title' => 'Sinkronisasi API'])
@section('content')
    <div class="overflow-hidden rounded-xl bg-white shadow-sm">
        <table class="rb-table text-left text-sm">
            <thead>
                <tr>
                    <th>Metode</th>
                    <th>Endpoint</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($endpoints as $row)
                    <tr>
                        <td>
                            <span class="rounded-full bg-slate-900 px-2 py-1 text-[10px] font-bold text-white">{{ $row['method'] }}</span>
                        </td>
                        <td><code class="break-all text-xs">{{ $row['url'] }}</code></td>
                        <td class="text-slate-600">{{ $row['note'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
