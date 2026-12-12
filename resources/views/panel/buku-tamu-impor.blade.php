@extends('layouts.panel', ['title' => 'Impor Buku Tamu'])
@section('content')
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="rounded-xl bg-white shadow-sm p-5">
            <h2 class="text-sm font-bold">Impor dari CSV</h2>
            <p class="mt-1 text-xs text-slate-500">
                Kolom wajib: <code>nama_lengkap</code>, <code>nama_tujuan</code>, <code>keperluan</code>.
                Kolom lain opsional. Siapkan di Excel lalu pilih "Simpan sebagai CSV".
            </p>

            <a href="{{ route('panel.'.$panel.'.buku-tamu.template') }}"
               class="mt-3 inline-flex min-h-11 items-center rounded-xl bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm">
                Unduh template CSV
            </a>

            <form class="rb-form" method="POST" action="{{ route('panel.'.$panel.'.buku-tamu.import') }}" enctype="multipart/form-data" class="rb-form mt-4 space-y-3">
                @csrf
                <input type="file" name="berkas" accept=".csv,text/csv" required
                       class="rb-file">
                @if(isset($errors)) @error('berkas') <p class="text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror @endif
                <button class="min-h-11 rounded-xl bg-[#1E40AF] px-5 text-sm font-bold text-white shadow-sm hover:bg-blue-800">Impor</button>
            </form>
        </section>

        <section class="rounded-xl bg-white shadow-sm p-5">
            <h2 class="text-sm font-bold">Verifikasi massal</h2>
            <p class="mt-1 text-xs text-slate-500">Pilih beberapa tamu di daftar, lalu ubah statusnya sekaligus dari halaman daftar.</p>

            <form class="rb-form" method="POST" action="{{ route('panel.'.$panel.'.buku-tamu.bulk') }}" class="rb-form mt-4 space-y-3">
                @csrf
                <label class="block text-xs font-bold uppercase tracking-wide text-slate-500">ID tamu (pisahkan koma)</label>
                <input name="ids[]" placeholder="1,2,3" required
                       class="min-h-11 w-full rounded-xl border border-slate-200 px-4 text-sm">

                <label class="block text-xs font-bold uppercase tracking-wide text-slate-500">Status baru</label>
                <select name="status" class="min-h-11 w-full rounded-xl border border-slate-200 px-4 text-sm">
                    @foreach(['Menunggu', 'Diterima', 'Selesai', 'Ditolak'] as $s)
                        <option value="{{ $s }}">{{ $s }}</option>
                    @endforeach
                </select>

                <button class="min-h-11 rounded-xl bg-[#1E40AF] px-5 text-sm font-bold text-white shadow-sm hover:bg-blue-800">Perbarui status</button>
            </form>
        </section>
    </div>
@endsection
