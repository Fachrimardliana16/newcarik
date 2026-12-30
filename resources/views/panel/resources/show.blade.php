@extends('layouts.panel', ['title' => $def['title']])
@section('content')
    <div class="ui-page show-page">
        <div class="ui-card overflow-hidden">
            <header class="ui-card-head">
                <div>
                    <h2 class="ui-card-title">Detail {{ $def['title'] }}</h2>
                    <p class="ui-card-subtitle">Informasi utama naskah atau data yang tercatat.</p>
                </div>
                <a href="{{ route("panel.$panel.resource.index", $resource) }}" class="ui-btn ui-btn-quiet ui-btn-sm">Daftar</a>
            </header>
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-3">
                @foreach($def['columns'] as $path => $col)
                    @php [$label, $type] = is_array($col) ? [$col[0], $col[1] ?? 'text'] : [$col, 'text']; @endphp
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                        <dd class="text-sm font-medium">{{ data_get($row, $path) ?? '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        @if($row instanceof \App\Models\SuratMasuk || $row instanceof \App\Models\SuratKeluar || $row instanceof \App\Models\NotaDinas)
            <div class="ui-card ui-card-pad">
                <h2 class="text-sm font-bold text-slate-800">Arsip</h2>
                @if($row->arsip)
                    <p class="mt-1 text-xs text-slate-600">
                        Sudah terarsip sebagai
                        <a class="font-bold text-[#1E40AF] hover:underline" href="{{ route('panel.'.$panel.'.resource.show', ['arsip', $row->arsip->id]) }}">{{ $row->arsip->nomor_arsip }}</a>
                        · Status {{ $row->arsip->status_arsip }} · {{ $row->arsip->fase_retensi }}
                    </p>
                @elseif(($row instanceof \App\Models\SuratMasuk && $row->status === 'Selesai')
                    || ($row instanceof \App\Models\SuratKeluar && $row->signature_hash && $row->signed_at)
                    || ($row instanceof \App\Models\NotaDinas && $row->status === 'Disetujui'))
                    <p class="mt-1 text-xs text-slate-600">Naskah sudah legal/final tetapi belum tercatat di arsip.</p>
                    @if(auth()->user()->can('create_arsip'))
                        <form method="POST" action="{{ route('panel.'.$panel.'.arsipkan', ['resource' => $resource, 'record' => $row->id]) }}" class="mt-3">
                            @csrf
                            <button class="min-h-10 ui-btn ui-btn-primary ui-btn-sm">Arsipkan Sekarang</button>
                        </form>
                    @endif
                @else
                    <p class="mt-1 text-xs text-slate-500">
                        Belum diarsipkan. Arsip otomatis dibuat setelah naskah legal/final
                        (Surat Keluar sudah ditandatangani TTE, Surat Masuk berstatus Selesai).
                    </p>
                @endif
                @error('arsip') <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
            </div>
        @endif

        {{-- ===== Tawaran jadwal: hanya muncul bila perihalnya undangan ===== --}}
        @php
            $teksPerihal = mb_strtolower(($row->perihal ?? '').' '.($row->isi_ringkas ?? ''));

            // Kata kunci undangan. Daftar ini yang menentukan apakah tombol
            // "Masukkan ke Kalender" ditawarkan — bukan admin yang menebak.
            $kataUndangan = ['undangan', 'mengundang', 'rapat', 'pertemuan', 'sosialisasi',
                'rapat koordinasi', 'pembahasan', 'evaluasi', 'verifikasi', 'kegiatan', 'acara', 'penyuluhan'];
            $adaUndangan = collect($kataUndangan)->contains(fn ($k) => str_contains($teksPerihal, $k));
            $sudahDijadwalkan = $row instanceof \App\Models\SuratMasuk
                && $row->splaners()->exists();
        @endphp

        @if($row instanceof \App\Models\SuratMasuk && $adaUndangan)
            <div class="ui-card !border-amber-200 !bg-amber-50/70 p-4 sm:p-5">
                <h2 class="text-sm font-bold text-amber-900">Perihal ini tampak undangan</h2>
                <p class="mt-1 text-xs leading-relaxed text-amber-800">
                    Sistem menemukan kata kunci undangan pada perihal. Jadwalkan ke kalender agar
                    rapat/kegiatan ini tidak terlewat, sekaligus tetap tertaut ke surat aslinya.
                </p>

                @if($sudahDijadwalkan)
                    <p class="mt-3 inline-flex items-center gap-2 rounded-lg bg-white px-3 py-2 text-xs font-semibold text-emerald-700">
                        Sudah dijadwalkan di kalender
                    </p>
                @else
                    <a href="{{ route('panel.'.$panel.'.surat-masuk.jadwalkan.form', $row->id) }}"
                       class="mt-3 inline-flex min-h-11 items-center gap-2 rounded-lg bg-amber-600 px-4 text-sm font-semibold text-white hover:bg-amber-700">
                        Masukkan ke Kalender Agenda
                    </a>
                @endif
            </div>
        @endif

        {{-- Aksi ACC bertingkat & TTE --}}
        @php
            $me = auth()->user();
            $isSuratMasuk = $row instanceof \App\Models\SuratMasuk;
            $isSuratKeluar = $row instanceof \App\Models\SuratKeluar;
            $canAdvance = $isSuratMasuk && \App\Support\ApprovalChain::canAdvance($row, $me);
            $isSigner = $isSuratKeluar && $row->penandatangan_id === $me->id;
            $isPlh = $isSuratKeluar && $row->penandatangan_id !== null
                && \App\Services\DelegationService::checkDelegation($row->penandatangan_id, $me->id);
        @endphp

        @php
            $saya = auth()->user();
            $bolehKelola = \App\Support\DocumentVisibility::seesEverything($saya) || $saya->hasRole('sekretaris');
        @endphp

        @if($row instanceof \App\Models\NotaDinas)
            <div class="ui-card ui-card-pad">
                <h2 class="text-sm font-bold text-slate-800">Alur Nota Dinas</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Status sekarang: <span class="font-bold text-slate-800">{{ $row->status }}</span>
                    @if($row->kategori) · {{ $row->kategori->name }} @endif
                    @if($row->catatan_verifikator) · Catatan: {{ $row->catatan_verifikator }} @endif
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @if($row->status === 'Draft')
                        <form method="POST" action="{{ route('panel.'.$panel.'.nota-dinas.submit', $row->id) }}">
                            @csrf
                            <button class="ui-btn ui-btn-primary ui-btn-sm">Ajukan Persetujuan</button>
                        </form>
                    @elseif($row->status === 'Diajukan')
                        <form method="POST" action="{{ route('panel.'.$panel.'.nota-dinas.approve', $row->id) }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <input name="catatan_verifikator" placeholder="Catatan verifikator (opsional)" class="min-h-11 rounded-xl border border-slate-300 px-4 text-sm">
                            <button class="ui-btn ui-btn-success ui-btn-sm">Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('panel.'.$panel.'.nota-dinas.reject', $row->id) }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <input name="catatan_verifikator" placeholder="Alasan penolakan" class="min-h-11 rounded-xl border border-slate-300 px-4 text-sm">
                            <button class="ui-btn ui-btn-danger ui-btn-sm">Tolak</button>
                        </form>
                    @endif
                </div>
                @if($row->qr_code)
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                        <a class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-200"
                           href="{{ route('val.nota', $row->qr_code) }}" target="_blank" rel="noopener">Verifikasi QR Nota Dinas</a>
                        @if($row->signature_hash && $row->signed_at)
                            <span class="text-slate-500">Ditandatangani TTE {{ $row->signer->name ?? '' }} · {{ $row->signed_at->translatedFormat('d M Y H:i') }}</span>
                        @endif
                    </div>
                @endif
                @error('nota') <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
            </div>
        @endif

        @if($row instanceof \App\Models\SuratMasuk && $row->status === 'Menunggu Verifikasi' && ($bolehKelola || auth()->user()->can('create_surat::masuk')))
            <div class="ui-card !border-indigo-200 !bg-indigo-50/70 p-4 sm:p-5">
                <h2 class="text-sm font-bold text-indigo-900">Verifikasi &amp; Registrasi Surat Masuk Publik</h2>
                <p class="mt-1 text-xs text-indigo-800">Tetapkan tujuan surat dan nomor agenda resmi sebelum masuk rantai disposisi.</p>
                <form method="POST" action="{{ route('panel.'.$panel.'.surat-masuk.registrasi', $row->id) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label for="reg-tujuan" class="text-xs font-semibold text-slate-600">Tujuan / Penerima</label>
                        <select id="reg-tujuan" name="tujuan_user_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach(\App\Models\User::orderBy('name')->get() as $u)
                                <option value="{{ $u->id }}" @selected((string) old('tujuan_user_id') === (string) $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="reg-agenda" class="text-xs font-semibold text-slate-600">Nomor Agenda (opsional)</label>
                        <input id="reg-agenda" name="nomor_agenda" value="{{ old('nomor_agenda') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Otomatis bila kosong">
                    </div>
                    <div class="sm:col-span-2">
                        <button class="min-h-11 rounded-xl bg-indigo-700 px-5 text-sm font-bold text-white shadow-sm hover:bg-indigo-800">Verifikasi &amp; Registrasi</button>
                    </div>
                </form>
                @error('registrasi') <p class="mt-2 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
            </div>
        @endif

        @if($row instanceof \App\Models\SuratKeluar && $row->verifikator_id && ! $row->verified_at)
            @php $meV = auth()->user(); @endphp
            @if((int) $row->verifikator_id === (int) $meV->id || $bolehKelola)
                <div class="ui-card !border-sky-200 !bg-sky-50/70 p-4 sm:p-5">
                    <h2 class="text-sm font-bold text-sky-900">Verifikasi Naskah</h2>
                    <p class="mt-1 text-xs text-sky-800">Verifikator: {{ $row->verifikator->name ?? '—' }}. Naskah harus diverifikasi sebelum TTE.</p>
                    <form method="POST" action="{{ route('panel.'.$panel.'.approval.verify', $row->id) }}" class="mt-3 flex flex-wrap items-end gap-2">
                        @csrf
                        <input name="catatan_verifikasi" placeholder="Catatan verifikasi (opsional)" class="min-h-11 flex-1 rounded-xl border border-slate-300 px-4 text-sm">
                        <button class="min-h-11 rounded-xl bg-sky-700 px-5 text-sm font-bold text-white shadow-sm">Verifikasi Naskah</button>
                    </form>
                    @error('verifikasi') <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                </div>
            @endif
        @endif

        @if($row instanceof \App\Models\SuratKeluar && $row->verified_at)
            <div class="ui-card ui-card-pad !py-3.5 text-xs text-slate-600">
                Diverifikasi oleh <strong>{{ $row->verifikator->name ?? \App\Models\User::find($row->verified_by_id)?->name ?? '—' }}</strong>
                pada {{ $row->verified_at->translatedFormat('d M Y H:i') }}.
                @if($row->catatan_verifikasi) Catatan: {{ $row->catatan_verifikasi }} @endif
            </div>
        @endif

        @if($row instanceof \App\Models\SuratKeluar && $row->signature_hash && $row->signed_at)
            <div class="ui-card ui-card-pad">
                <h2 class="text-sm font-bold text-slate-800">Pengiriman Surat</h2>
                @if($row->sent_at)
                    <p class="mt-1 text-xs text-slate-600">Terkirim ke <strong>{{ $row->sent_to }}</strong> via {{ $row->delivery_method }} · {{ $row->sent_at->translatedFormat('d M Y H:i') }}</p>
                @else
                    <form method="POST" action="{{ route('panel.'.$panel.'.approval.kirim', $row->id) }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                        @csrf
                        <input name="sent_to" placeholder="Tujuan pengiriman" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <select name="delivery_method" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach(['Surat' => 'Surat', 'Email' => 'Email', 'Kurir' => 'Kurir', 'Faksimili' => 'Faksimili', 'Sistem Internal' => 'Sistem Internal'] as $v => $l)
                                <option value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </select>
                        <button class="ui-btn ui-btn-success ui-btn-sm">Catat Pengiriman</button>
                    </form>
                    @error('kirim') <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                @endif
            </div>
        @endif

        @if($row instanceof \App\Models\Arsip)
            <div class="ui-card ui-card-pad">
                <h2 class="text-sm font-bold text-slate-800">Alur Penyusutan &amp; Peminjaman Arsip</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Status: <strong>{{ $row->status_arsip }}</strong> · Fase JRA: <strong>{{ $row->fase_retensi }}</strong>
                    @if($row->rak || $row->boks) · Rak {{ $row->rak ?: '—' }} / Boks {{ $row->boks ?: '—' }} @endif
                    @if($row->berita_acara_nomor) · Berita Acara {{ $row->berita_acara_nomor }} ({{ optional($row->berita_acara_tanggal)->format('d-m-Y') }}) @endif
                </p>
                <div class="mt-2 flex flex-wrap gap-2 text-xs">
                    @if($row->checksum)
                        <span class="rounded bg-slate-100 px-2 py-1 font-mono text-slate-600">SHA-256: {{ $row->checksum }}</span>
                    @endif
                    <a href="{{ route('panel.'.$panel.'.arsip.ekspor-paket', $row->id) }}"
                       class="rounded-lg bg-slate-800 px-3 py-1.5 font-semibold text-white hover:bg-slate-700">Ekspor Paket Arsip (ZIP)</a>
                </div>

                @if(auth()->user()->can('update_arsip'))
                    <div class="mt-4 flex flex-wrap items-end gap-2">
                        @if($row->status_arsip === 'Aktif')
                            <form method="POST" action="{{ route('panel.'.$panel.'.arsip.pindah-inaktif', $row->id) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <input name="rak" placeholder="Rak" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <input name="boks" placeholder="Boks" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <button class="min-h-10 rounded-lg bg-amber-600 px-4 text-sm font-semibold text-white">Pindahkan ke Inaktif</button>
                            </form>
                        @endif
                        @if($row->status_arsip === 'Inaktif')
                            <form method="POST" action="{{ route('panel.'.$panel.'.arsip.usul-musnah', $row->id) }}">
                                @csrf
                                <button class="min-h-10 rounded-lg bg-rose-600 px-4 text-sm font-semibold text-white">Usulkan Musnah</button>
                            </form>
                        @endif
                        @if($row->status_arsip === 'Usul Musnah')
                            <form method="POST" action="{{ route('panel.'.$panel.'.arsip.musnahkan', $row->id) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <input name="berita_acara_nomor" placeholder="Nomor Berita Acara" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <input type="date" name="berita_acara_tanggal" value="{{ now()->toDateString() }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <input name="berita_acara_catatan" placeholder="Catatan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <button class="min-h-10 rounded-lg bg-rose-700 px-4 text-sm font-semibold text-white">Musnahkan</button>
                            </form>
                        @endif
                        @if(in_array($row->status_arsip, ['Inaktif', 'Usul Musnah'], true))
                            <form method="POST" action="{{ route('panel.'.$panel.'.arsip.serahkan', $row->id) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <input name="berita_acara_nomor" placeholder="No. Berita Acara Permanen" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <input type="date" name="berita_acara_tanggal" value="{{ now()->toDateString() }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <button class="min-h-10 rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white">Serahkan Permanen</button>
                            </form>
                        @endif
                    </div>
                    @error('arsip') <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                @endif

                @if($row->status_arsip === 'Inaktif' && ! $row->peminjamanAktif)
                    <form method="POST" action="{{ route('panel.'.$panel.'.arsip.pinjam', $row->id) }}" class="mt-4 grid gap-2 sm:grid-cols-4">
                        @csrf
                        <input name="keperluan" placeholder="Keperluan peminjaman" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm sm:col-span-2">
                        <input type="date" name="tanggal_pinjam" value="{{ now()->toDateString() }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button class="min-h-10 rounded-lg bg-indigo-700 px-4 text-sm font-semibold text-white">Pinjam Arsip</button>
                    </form>
                @endif

                @if($row->peminjamans()->exists())
                    <div class="mt-4 space-y-2">
                        @foreach($row->peminjamans()->with('peminjam')->latest('id')->get() as $p)
                            <div class="rounded-lg border border-slate-100 p-3 text-xs">
                                <span class="font-semibold">{{ $p->peminjam->name ?? '—' }}</span> · {{ $p->keperluan }} · {{ $p->tanggal_pinjam?->format('d-m-Y') }} · <strong>{{ $p->status }}</strong>
                                @if($p->status === 'Dipinjam' && ((int) $p->peminjam_id === (int) auth()->id() || auth()->user()->can('update_arsip')))
                                    <form method="POST" action="{{ route('panel.'.$panel.'.arsip.kembalikan', $p->id) }}" class="mt-1 inline-flex gap-2">
                                        @csrf
                                        <input name="catatan" placeholder="Catatan" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                        <button class="rounded-md bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white">Kembalikan</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        @if($row instanceof \App\Models\Notulensi)
            <div class="ui-card ui-card-pad">
                <h2 class="text-sm font-bold text-slate-800">Alur Notulensi</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Status sekarang:
                    <span class="font-bold text-slate-800">{{ $row->status }}</span>
                    @if($row->approved_by)
                        · disetujui {{ $row->approver->name ?? '' }} {{ $row->approved_at?->translatedFormat('d M Y H:i') }}
                    @endif
                </p>

                <div class="mt-3 flex flex-wrap gap-2">
                    @if($row->status === 'Draft')
                        <form method="POST" action="{{ route('panel.'.$panel.'.notulensi.submit', $row->id) }}">
                            @csrf
                            <button class="ui-btn ui-btn-primary ui-btn-sm">Ajukan Persetujuan</button>
                        </form>
                    @elseif($row->status === 'Pending Approval')
                        <form method="POST" action="{{ route('panel.'.$panel.'.notulensi.approve', $row->id) }}">
                            @csrf
                            <button class="ui-btn ui-btn-success ui-btn-sm">Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('panel.'.$panel.'.notulensi.reject', $row->id) }}">
                            @csrf
                            <button class="ui-btn ui-btn-danger ui-btn-sm">Tolak</button>
                        </form>
                    @elseif($row->status === 'Approved')
                        <form method="POST" action="{{ route('panel.'.$panel.'.notulensi.forward', $row->id) }}">
                            @csrf
                            <button class="ui-btn ui-btn-primary ui-btn-sm">Teruskan ke Peserta</button>
                        </form>
                    @endif
                </div>

                @error('notulensi') <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
            </div>
        @endif

        @if($canAdvance || $isSigner || $isPlh)
            <div class="rounded-xl bg-amber-50 p-5 ring-1 ring-amber-200">
                <h2 class="text-sm font-bold text-amber-900">Tindakan Persetujuan</h2>

                <div class="mt-3 flex flex-wrap gap-2">
                    @if($canAdvance)
                        <form method="POST" action="{{ route('panel.'.$panel.'.approval.advance', $row->id) }}">
                            @csrf
                            <button class="ui-btn ui-btn-primary hover:bg-amber-600">
                                Setujui &amp; Majukan Tahap
                            </button>
                        </form>
                    @endif

                    @if($isSigner || $isPlh)
                        <form method="POST" action="{{ route('panel.'.$panel.'.approval.sign', $row->id) }}">
                            @csrf
                            <input type="hidden" name="plh" value="{{ $isPlh ? 1 : 0 }}">
                            <button class="ui-btn ui-btn-success">
                                Tandatangani (TTE){{ $isPlh ? ' sebagai Plh' : '' }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('panel.'.$panel.'.approval.return', $row->id) }}"
                              class="flex items-end gap-2">
                            @csrf
                            <input name="alasan" placeholder="Alasan pengembalian" required
                                   class="min-h-11 rounded-xl border border-slate-300 px-4 text-sm">
                            <button class="ui-btn ui-btn-danger">Kembalikan</button>
                        </form>
                    @endif
                </div>

                @error('tahap') <p class="mt-2 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
                @error('tte') <p class="mt-2 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
            </div>
        @endif

        @php
            $saya = auth()->user();
            $bolehKelola = \App\Support\DocumentVisibility::seesEverything($saya) || $saya->hasRole('sekretaris');
        @endphp

        @if($row instanceof \App\Models\SuratKeluar && ! $row->suratMasuk()->exists() && $bolehKelola && $saya->can('create_surat::masuk'))
            <div class="ui-card ui-card-pad">
                <h2 class="text-sm font-bold text-slate-800">Registrasi Surat Masuk Internal</h2>
                <p class="mt-1 text-xs text-slate-500">Verifikasi surat ini lalu buat Surat Masuk internal dengan referensi lampiran yang sama.</p>
                <form method="POST" action="{{ route('panel.'.$panel.'.surat-keluar.registrasi', $row->id) }}" class="mt-3">
                    @csrf
                    <button class="ui-btn ui-btn-primary">
                        Verifikasi &amp; Registrasi ke Surat Masuk
                    </button>
                </form>
                @error('registrasi') <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
            </div>
        @endif

        @if($row instanceof \App\Models\SuratKeluar && $row->suratMasuk)
            <div class="ui-card ui-card-pad !py-3.5 text-sm">
                Sudah diregistrasi menjadi
                <a class="font-bold text-[#1E40AF] hover:underline" href="{{ route('panel.'.$panel.'.resource.show', ['surat-masuk', $row->suratMasuk->id]) }}">Surat Masuk {{ $row->suratMasuk->nomor_agenda }}</a>.
            </div>
        @endif

        @if($row instanceof \App\Models\SuratMasuk && $row->suratKeluar)
            <div class="ui-card ui-card-pad !py-3.5 text-sm">
                Berasal dari
                <a class="font-bold text-[#1E40AF] hover:underline" href="{{ route('panel.'.$panel.'.resource.show', ['surat-keluar', $row->suratKeluar->id]) }}">Surat Keluar {{ $row->suratKeluar->nomor_surat }}</a>.
            </div>
        @endif

        @if($row instanceof \App\Models\SuratKeluar && $row->template)
            <div class="ui-card ui-card-pad">
                <h2 class="text-sm font-bold text-slate-800">Template Surat</h2>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $row->template->name }} · {{ $row->template->kategori_label }}
                    @if($row->template->file_path)
                        · <a class="font-semibold text-[#1E40AF] hover:underline" href="{{ route('file.download', ['path' => $row->template->file_path]) }}">Unduh File Template</a>
                    @endif
                    @if($row->dokumen_template_path)
                        · <a class="font-semibold text-emerald-700 hover:underline" href="{{ route('file.download', ['path' => $row->dokumen_template_path]) }}">Unduh Hasil Mail-Merge (DOCX)</a>
                    @endif
                </p>
                @if(! empty($row->data_template))
                    <dl class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach($row->template->fields as $tf)
                            @if(isset($row->data_template[$tf['key']]))
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ $tf['label'] }}</dt>
                                    <dd class="text-sm text-slate-700">{{ $row->data_template[$tf['key']] }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                @endif
            </div>
        @endif

        @if($row instanceof \App\Models\SuratMasuk && $saya->can('create_disposisi') && ! in_array($row->status, ['Selesai', 'Dikembalikan'], true))
            @php
                $opsiTujuan = app(\App\Services\DisposisiRoutingService::class)->recipientOptionsFor($saya);
                $disposisiTerakhir = $row->disposisis()->latest('id')->first();
                $isReDisposisi = $disposisiTerakhir
                    && (int) $disposisiTerakhir->kepada_user_id === (int) $saya->id
                    && $disposisiTerakhir->status !== 'Selesai';
            @endphp
            @if($opsiTujuan !== [])
                <div class="ui-card ui-card-pad">
                    <h2 class="text-sm font-bold text-slate-800">{{ $isReDisposisi ? 'Teruskan / Re-Disposisi' : 'Buat Disposisi' }}</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        @if($isReDisposisi)
                            Teruskan disposisi yang Anda terima ke pejabat/petugas berikutnya. Disposisi Anda sebelumnya akan ditandai <strong>Diteruskan</strong>.
                        @else
                            Teruskan surat ini ke pejabat/petugas sesuai alur.
                        @endif
                    </p>
                    <form method="POST" action="{{ route('panel.'.$panel.'.resource.store', 'disposisi') }}" class="rb-form mt-3 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <input type="hidden" name="surat_masuk_id" value="{{ $row->id }}">
                        <div>
                            <label for="d-kepada">Disposisikan Kepada</label>
                            <select id="d-kepada" name="kepada_user_id" class="rb-select" required>
                                @foreach($opsiTujuan as $id => $nama)
                                    <option value="{{ $id }}" @selected((string) old('kepada_user_id') === (string) $id)>{{ $nama }}</option>
                                @endforeach
                            </select>
                            @error('kepada_user_id') <p class="rb-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="d-prioritas">Prioritas</label>
                            <select id="d-prioritas" name="prioritas" class="rb-select">
                                @foreach(['Normal' => 'Normal', 'Tinggi' => 'Tinggi', 'Segera' => 'Segera', 'Rendah' => 'Rendah'] as $val => $lbl)
                                    <option value="{{ $val }}" @selected(old('prioritas', 'Normal') === $val)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                            @error('prioritas') <p class="rb-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="d-instruksi">Instruksi</label>
                            <textarea id="d-instruksi" name="instruksi" rows="3" class="rb-textarea" required placeholder="Tulis instruksi…">{{ old('instruksi') }}</textarea>
                            @error('instruksi') <p class="rb-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="d-tembusan">Tembusan (opsional, pisahkan koma)</label>
                            <input id="d-tembusan" name="tembusan" type="text" value="{{ old('tembusan') }}" class="rb-input" placeholder="Contoh: Kepala Bagian Umum, Arsip">
                            @error('tembusan') <p class="rb-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <button class="ui-btn ui-btn-primary">Kirim Disposisi</button>
                        </div>
                    </form>
                </div>
            @endif
        @endif

        @if($row instanceof \App\Models\SuratMasuk && $row->disposisis()->exists())
            <div class="ui-card ui-card-pad">
                <h2 class="text-sm font-bold text-slate-800">Riwayat Disposisi</h2>
                <div class="mt-3 space-y-3">
                    @foreach($row->disposisis()->with(['dariUser', 'kepadaUser'])->orderBy('id')->get() as $d)
                        <div class="rounded-lg border border-slate-100 p-3 text-xs">
                            <p class="font-semibold text-slate-800">{{ $d->dariUser?->name ?? '—' }} → {{ $d->kepadaUser?->name ?? '—' }}</p>
                            <p class="mt-1 text-slate-600">{{ $d->instruksi }}</p>
                            <p class="mt-1 text-[10px] uppercase tracking-wide text-slate-400">
                                Tahap {{ $d->step }} · {{ $d->status }} · {{ $d->created_at?->translatedFormat('d M Y H:i') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($row instanceof \App\Models\SuratMasuk && $bolehKelola && ! in_array($row->status, ['Selesai', 'Dikembalikan'], true))
            <div class="ui-card ui-card-pad">
                <h2 class="text-sm font-bold text-slate-800">Kembalikan Surat Masuk</h2>
                <p class="mt-1 text-xs text-slate-500">Kembalikan ke pencatat bila data belum lengkap.</p>
                <form method="POST" action="{{ route('panel.'.$panel.'.approval.return-masuk', $row->id) }}" class="mt-3 flex flex-wrap items-end gap-2">
                    @csrf
                    <input name="alasan" placeholder="Alasan pengembalian" required
                           class="min-h-11 flex-1 rounded-xl border border-slate-300 px-4 text-sm">
                    <button class="ui-btn ui-btn-danger">Kembalikan</button>
                </form>
                @error('alasan') <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
            </div>
        @endif

        @if($row instanceof \App\Models\Disposisi && ((int) $row->kepada_user_id === (int) $saya->id || $bolehKelola))
            <div class="ui-card ui-card-pad">
                <h2 class="text-sm font-bold text-slate-800">Tindak Lanjut Disposisi</h2>
                <p class="mt-1 text-xs text-slate-500">Status: <span class="font-bold">{{ $row->status }}</span></p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @if(! $row->dibaca_pada)
                        <form method="POST" action="{{ route('panel.'.$panel.'.disposisi.baca', $row->id) }}">
                            @csrf
                            <button class="ui-btn ui-btn-primary">Konfirmasi Baca</button>
                        </form>
                    @endif
                    @if($row->status !== 'Selesai')
                        <form method="POST" action="{{ route('panel.'.$panel.'.disposisi.selesai', $row->id) }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <input name="catatan_penyelesaian" placeholder="Catatan penyelesaian (opsional)"
                                   class="min-h-11 rounded-xl border border-slate-300 px-4 text-sm">
                            <button class="ui-btn ui-btn-success">Tandai Selesai</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        <div class="show-actions flex flex-wrap gap-2">
            @if($row instanceof \App\Models\SuratKeluar && $row->qr_code)
                <a href="{{ route('val.document', $row->qr_code) }}" target="_blank" rel="noopener" class="ui-btn ui-btn-secondary">
                    Verifikasi QR
                </a>
                <a href="{{ route('surat-keluar.print', $row->id) }}" target="_blank" rel="noopener" class="ui-btn ui-btn-secondary">
                    Cetak PDF
                </a>
            @endif

            @if(!empty($row->file_path))
                <a href="{{ route('file.download', ['path' => $row->file_path]) }}" class="ui-btn ui-btn-secondary">
                    Unduh Berkas
                </a>
                <a href="{{ route('file.preview', ['path' => $row->file_path]) }}" target="_blank" rel="noopener" class="ui-btn ui-btn-secondary">
                    Pratinjau
                </a>
            @endif

            @if(! ($row instanceof \App\Models\Disposisi))
                <a href="{{ route("panel.$panel.resource.edit", [$resource, $row->id]) }}"
                   class="ui-btn ui-btn-primary">Ubah</a>

                <form method="POST" action="{{ route("panel.$panel.resource.destroy", [$resource, $row->id]) }}"
                      onsubmit="return confirm('Hapus data ini?')">
                    @csrf @method('DELETE')
                    <button class="ui-btn ui-btn-danger">Hapus</button>
                </form>
            @endif

            <a href="{{ route("panel.$panel.resource.index", $resource) }}"
               class="ui-btn ui-btn-secondary">Kembali</a>
        </div>
    </div>
@endsection
