<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ApprovalHistory;
use App\Models\StatusSurat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Support\DocumentVisibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Registrasi Surat Keluar internal menjadi Surat Masuk.
 *
 * Lampiran memakai referensi file yang sama (tidak diunggah ulang), dan
 * relasi surat_keluar_id menautkan kedua naskah.
 */
class RegistrasiSuratKeluarController extends Controller
{
    public function store(Request $request, SuratKeluar $record): RedirectResponse
    {
        $this->authorize('create', SuratMasuk::class);

        $user = $request->user();

        if (! DocumentVisibility::allows($record, $user) && ! $user->hasRole('sekretaris')) {
            abort(403, 'Anda tidak berwenang meregistrasi surat keluar ini.');
        }

        $data = $request->validate([
            'tujuan_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $panel = (string) $request->attributes->get('carik.panel', 'app');

        if ($record->suratMasuk()->exists()) {
            return back()->withErrors([
                'registrasi' => 'Surat keluar ini sudah diregistrasi menjadi surat masuk.',
            ]);
        }

        $tujuanId = $data['tujuan_user_id']
            ?? User::whereHas('roles', fn ($q) => $q->where('name', 'direktur'))
                ->orderBy('id')
                ->value('id')
            ?? $user->id;

        $suratMasuk = DB::transaction(function () use ($record, $request, $tujuanId) {
            $user = $request->user();

            $nomor = $record->nomor_surat;
            if (SuratMasuk::where('nomor_surat', $nomor)->exists()) {
                $nomor .= '/SM';
            }

            $tahap = StatusSurat::whereRaw('lower(nama) = ?', ['review'])->value('id')
                ?? StatusSurat::orderBy('urutan')->value('id');

            $agenda = 'AG-'.now()->format('Ymd').'-'.str_pad(
                (string) (SuratMasuk::whereDate('created_at', today())->count() + 1),
                3,
                '0',
                STR_PAD_LEFT
            );

            $suratMasuk = SuratMasuk::create([
                'surat_keluar_id' => $record->id,
                'nomor_surat' => $nomor,
                'nomor_agenda' => $agenda,
                'tanggal_surat' => $record->tanggal_surat,
                'tanggal_diterima' => now()->toDateString(),
                'pengirim' => $record->creator?->name ?? $record->tujuan ?? 'Internal',
                'perihal' => $record->perihal,
                'sifat' => $record->sifat,
                'status' => 'Diterima',
                'status_surat_id' => $tahap,
                'tujuan_user_id' => $tujuanId,
                'isi_ringkas' => $record->isi_surat,
                // Satu sumber lampiran: referensi path & metadata yang sama.
                'file_path' => $record->file_path,
                'original_name' => $record->original_name,
                'mime_type' => $record->mime_type,
                'file_size' => $record->file_size,
                'file_size_asli' => $record->file_size_asli,
                'file_hash' => $record->file_hash,
                'klasifikasi_arsip_id' => $record->klasifikasi_arsip_id,
                'kode_fungsi' => $record->kode_fungsi,
                'keamanan' => $record->keamanan,
                'kecepatan' => $record->kecepatan,
                'jenis_naskah' => $record->jenis_naskah,
                'tenggat' => $record->tenggat,
                'created_by' => $user?->id,
                'updated_by' => $user?->id,
            ]);

            $sentId = StatusSurat::whereRaw('lower(nama) = ?', ['sent'])->value('id');

            $record->forceFill(array_merge(
                ['is_internal' => true],
                $sentId ? ['status_surat_id' => $sentId, 'status' => 'Terkirim'] : ['status' => 'Terkirim']
            ));
            $record->saveQuietly();

            ApprovalHistory::catat($suratMasuk, 'diregistrasi', $user, [
                'catatan' => 'Registrasi dari Surat Keluar '.$record->nomor_surat,
            ]);

            return $suratMasuk;
        });

        return redirect()
            ->route("panel.{$panel}.resource.show", ['surat-masuk', $suratMasuk->id])
            ->with('status', 'Surat keluar berhasil diregistrasi menjadi surat masuk.');
    }
}
