@extends('layouts.panel', ['title' => 'Profil Saya', 'subtitle' => 'Ubah data diri dan kata sandi'])

@section('content')
    <div class="grid gap-5 lg:grid-cols-2">
        <form class="rb-form" method="POST" action="{{ route('panel.'.$panel.'.profil.update') }}" class="rb-form rounded-xl bg-white p-5 shadow-sm">
            @csrf @method('PUT')
            <h2 class="text-sm font-bold text-slate-800">Data Diri</h2>

            <div class="mt-4 space-y-4">
                @foreach([['name', 'Nama Lengkap', 'text'], ['username', 'Username', 'text'], ['email', 'Email', 'email']] as [$f, $label, $type])
                    <div>
                        <label for="{{ $f }}" class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</label>
                        <input id="{{ $f }}" name="{{ $f }}" type="{{ $type }}" value="{{ old($f, $user->{$f}) }}"
                               class="rb-input">
                        @error($f) <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>

            <button class="mt-5 inline-flex items-center rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-900">
                Simpan Profil
            </button>
        </form>

        <form class="rb-form" method="POST" action="{{ route('panel.'.$panel.'.profil.password') }}" class="rb-form rounded-xl bg-white p-5 shadow-sm">
            @csrf @method('PUT')
            <h2 class="text-sm font-bold text-slate-800">Kata Sandi</h2>

            <div class="mt-4 space-y-4">
                @foreach([['password_lama', 'Kata Sandi Lama'], ['password', 'Kata Sandi Baru'], ['password_confirmation', 'Ulangi Kata Sandi Baru']] as [$f, $label])
                    <div>
                        <label for="{{ $f }}" class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</label>
                        <input id="{{ $f }}" name="{{ $f }}" type="password" autocomplete="new-password"
                               class="rb-input">
                        @error($f) <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>

            <p class="mt-3 text-xs text-slate-500">Minimal 8 karakter. Setelah diubah, sesi lain tetap berjalan.</p>

            <button class="mt-4 inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
                Ubah Kata Sandi
            </button>
        </form>
    </div>
@endsection
