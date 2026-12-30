@extends('layouts.panel', ['title' => 'Impor Buku Tamu'])
@section('content')
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="ui-card ui-card-pad">
            <h2 class="text-sm font-bold">Impor dari CSV</h2>
            <p class="mt-1 text-xs text-slate-500">
                Kolom wajib: <code>nama_lengkap</code>, <code>nama_tujuan</code>, <code>keperluan</code>.
                Kolom lain opsional. Siapkan di Excel lalu pilih "Simpan sebagai CSV".
            </p>

            <a href="{{ route('panel.'.$panel.'.buku-tamu.template') }}"
               class="ui-btn ui-btn-secondary ui-btn-sm mt-3">
                Unduh template CSV
            </a>

            <form method="POST" action="{{ route('panel.'.$panel.'.buku-tamu.import') }}" enctype="multipart/form-data" class="rb-form mt-4 space-y-3">
                @csrf
                <input type="file" name="berkas" accept=".csv,text/csv" required
                       class="rb-file">
                @if(isset($errors)) @error('berkas') <p class="text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror @endif
                <button class="ui-btn ui-btn-primary">Impor</button>
            </form>
        </section>

        <section class="ui-card ui-card-pad">
            <h2 class="text-sm font-bold">Verifikasi massal</h2>
            <p class="mt-1 text-xs text-slate-500">Pilih beberapa tamu di daftar, lalu ubah statusnya sekaligus dari halaman daftar.</p>

            <form method="POST" action="{{ route('panel.'.$panel.'.buku-tamu.bulk') }}" class="rb-form mt-4 space-y-3">
                @csrf
                <label class="ui-label">ID tamu (pisahkan koma)</label>
                <input name="ids[]" placeholder="1,2,3" required
                       class="ui-input">

                <label class="ui-label">Status baru</label>
                <select name="status" class="ui-input">
                    @foreach(['Menunggu', 'Diterima', 'Selesai', 'Ditolak'] as $s)
                        <option value="{{ $s }}">{{ $s }}</option>
                    @endforeach
                </select>

                <button class="ui-btn ui-btn-primary">Perbarui status</button>
            </form>
        </section>
    </div>
@endsection
