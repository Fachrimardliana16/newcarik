@extends('layouts.panel', ['title' => $def['title']])
@section('content')
    <div class="max-w-3xl space-y-4">
        <div class="rounded-xl bg-white shadow-sm p-5">
            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach($def['columns'] as $path => $col)
                    @php [$label, $type] = is_array($col) ? [$col[0], $col[1] ?? 'text'] : [$col, 'text']; @endphp
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                        <dd class="text-sm font-medium">{{ data_get($row, $path) ?? '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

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
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-5">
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

        @if($row instanceof \App\Models\Notulensi)
            <div class="rounded-xl bg-white p-5 shadow-sm">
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
                            <button class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-900">Ajukan Persetujuan</button>
                        </form>
                    @elseif($row->status === 'Pending Approval')
                        <form method="POST" action="{{ route('panel.'.$panel.'.notulensi.approve', $row->id) }}">
                            @csrf
                            <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-emerald-700">Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('panel.'.$panel.'.notulensi.reject', $row->id) }}">
                            @csrf
                            <button class="rounded-lg bg-rose-50 px-4 py-2 text-sm font-medium text-rose-700 shadow-sm">Tolak</button>
                        </form>
                    @elseif($row->status === 'Approved')
                        <form method="POST" action="{{ route('panel.'.$panel.'.notulensi.forward', $row->id) }}">
                            @csrf
                            <button class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-900">Teruskan ke Peserta</button>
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
                            <button class="min-h-11 rounded-xl bg-[#1E40AF] px-5 text-sm font-bold text-white shadow-sm hover:bg-blue-800 hover:bg-amber-600">
                                Setujui &amp; Majukan Tahap
                            </button>
                        </form>
                    @endif

                    @if($isSigner || $isPlh)
                        <form method="POST" action="{{ route('panel.'.$panel.'.approval.sign', $row->id) }}">
                            @csrf
                            <input type="hidden" name="plh" value="{{ $isPlh ? 1 : 0 }}">
                            <button class="min-h-11 rounded-xl bg-emerald-600 px-5 text-sm font-bold text-white shadow-sm hover:bg-emerald-700">
                                Tandatangani (TTE){{ $isPlh ? ' sebagai Plh' : '' }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('panel.'.$panel.'.approval.return', $row->id) }}"
                              class="flex items-end gap-2">
                            @csrf
                            <input name="alasan" placeholder="Alasan pengembalian" required
                                   class="min-h-11 rounded-xl border border-slate-300 px-4 text-sm">
                            <button class="min-h-11 rounded-xl bg-rose-50 px-5 text-sm font-bold text-rose-600">Kembalikan</button>
                        </form>
                    @endif
                </div>

                @error('tahap') <p class="mt-2 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
                @error('tte') <p class="mt-2 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="flex flex-wrap gap-2">
            @if($row instanceof \App\Models\SuratKeluar && $row->qr_code)
                <a href="{{ route('val.document', $row->qr_code) }}" target="_blank" rel="noopener"
                   class="grid min-h-11 place-items-center rounded-xl bg-white shadow-sm px-5 text-sm font-semibold text-slate-700">
                    Verifikasi QR
                </a>
                <a href="{{ route('surat-keluar.print', $row->id) }}" target="_blank" rel="noopener"
                   class="grid min-h-11 place-items-center rounded-xl bg-white shadow-sm px-5 text-sm font-semibold text-slate-700">
                    Cetak PDF
                </a>
            @endif

            @if(!empty($row->file_path))
                <a href="{{ route('file.download', ['path' => $row->file_path]) }}"
                   class="grid min-h-11 place-items-center rounded-xl bg-white shadow-sm px-5 text-sm font-semibold text-slate-700">
                    Unduh Berkas
                </a>
                <a href="{{ route('file.preview', ['path' => $row->file_path]) }}" target="_blank" rel="noopener"
                   class="grid min-h-11 place-items-center rounded-xl bg-white shadow-sm px-5 text-sm font-semibold text-slate-700">
                    Pratinjau
                </a>
            @endif

            <a href="{{ route("panel.$panel.resource.edit", [$resource, $row->id]) }}"
               class="grid min-h-11 place-items-center rounded-xl bg-[#1E40AF] px-5 text-sm font-bold text-white shadow-sm hover:bg-blue-800">Ubah</a>

            <form method="POST" action="{{ route("panel.$panel.resource.destroy", [$resource, $row->id]) }}"
                  onsubmit="return confirm('Hapus data ini?')">
                @csrf @method('DELETE')
                <button class="min-h-11 rounded-xl bg-rose-50 px-5 text-sm font-bold text-rose-600">Hapus</button>
            </form>

            <a href="{{ route("panel.$panel.resource.index", $resource) }}"
               class="grid min-h-11 place-items-center rounded-xl bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm">Kembali</a>
        </div>
    </div>
@endsection
