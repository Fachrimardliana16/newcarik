<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Notulensi;
use App\Models\NotulensiDokumentasi;
use App\Models\NotulensiHadir;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Notulensi rapat daring.
 *
 * Permintaan: notulensi bisa dibagikan oleh sekretaris, WAJIB menyertakan
 * dokumentasi dan daftar hadir online, dan harus terverifikasi TTE.
 *
 * Alur:
 *   1. sekretaris membuat notulensi  → token_hadir dibuat
 *   2. tautan daftar hadir dibagikan → peserta mengisi kehadiran sendiri
 *   3. sekretaris mengunggah dokumentasi (foto/berkas rapat)
 *   4. sekretaris menandatangani      → signature_hash + qr_code
 *   5. halaman verifikasi publik membuktikan keasliannya
 */
class NotulensiRapatController extends Controller
{
    /** Tautan daftar hadir daring (publik, memakai token). */
    public function daftarHadir(string $token): View
    {
        $notulensi = Notulensi::query()->where('token_hadir', $token)->firstOrFail();

        return view('notulensi.daftar-hadir', [
            'notulensi' => $notulensi,
            'hadir' => $notulensi->daftarHadir()->orderBy('id')->get(),
        ]);
    }

    /** Peserta menandai kehadirannya sendiri. */
    public function simpanHadir(Request $request, string $token): RedirectResponse
    {
        $notulensi = Notulensi::query()->where('token_hadir', $token)->firstOrFail();

        // Notulensi yang sudah ditandatangani tidak boleh lagi diubah daftar hadirnya.
        if ($notulensi->signed_at !== null) {
            return back()->withErrors([
                'hadir' => 'Notulensi sudah ditandatangani; daftar hadir tidak dapat diubah lagi.',
            ]);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'unit' => ['nullable', 'string', 'max:150'],
            'kehadiran' => ['required', 'in:hadir,izin,tidak_hadir'],
        ]);

        $baris = NotulensiHadir::firstOrNew([
            'notulensi_id' => $notulensi->id,
            'nama' => $data['nama'],
        ]);

        $baris->fill($data + [
            'user_id' => $request->user()?->id,
            'dikonfirmasi_pada' => now(),
        ])->save();

        return back()->with('status', 'Kehadiran tercatat atas nama '.$baris->nama.'.');
    }

    /** Sekretaris menambah peserta dari daftar pengguna (undangan). */
    public function undang(Request $request, Notulensi $record): RedirectResponse
    {
        $this->authorize('update', $record);

        $data = $request->validate([
            'user_ids' => ['required', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $pengguna = \App\Models\User::query()->whereIn('id', $data['user_ids'])->get();

        foreach ($pengguna as $u) {
            NotulensiHadir::firstOrCreate(
                ['notulensi_id' => $record->id, 'nama' => $u->name],
                [
                    'user_id' => $u->id,
                    'jabatan' => $u->roles->pluck('name')->first(),
                    'unit' => $u->unit?->name,
                    'kehadiran' => 'izin',
                ]
            );
        }

        return back()->with('status', $pengguna->count().' peserta diundang.');
    }

    /** Unggah dokumentasi rapat. */
    public function unggahDokumentasi(Request $request, Notulensi $record): RedirectResponse
    {
        $this->authorize('update', $record);

        $request->validate([
            'berkas' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf,doc,docx'],
            'keterangan' => ['nullable', 'string', 'max:190'],
        ]);

        $file = $request->file('berkas');

        if (! \App\Support\BerkasAman::sah($file, ['jpg', 'jpeg', 'png', 'pdf', 'docx'])) {
            return back()->withErrors(['berkas' => \App\Support\BerkasAman::alasan($file, ['jpg', 'jpeg', 'png', 'pdf', 'docx'])]);
        }

        // Dokumen rapat adalah data internal: simpan terenkripsi seperti lampiran lain.
        $stored = \App\Services\FileEncryptionService::store($file, 'notulensi/dokumentasi');

        NotulensiDokumentasi::create([
            'notulensi_id' => $record->id,
            'file_path' => $stored['path'],
            'nama_asli' => $stored['original_name'],
            'mime_type' => $stored['mime_type'],
            'ukuran' => $stored['original_size'],
            'keterangan' => $request->input('keterangan'),
            'diunggah_oleh' => $request->user()?->id,
        ]);

        return back()->with('status', 'Dokumentasi rapat ditambahkan.');
    }

    /**
     * Tandatangani notulensi secara elektronik.
     *
     * Syaratnya nyata, bukan formalitas: harus ada daftar hadir dan minimal
     * satu dokumentasi. Notulensi tanpa bukti rapat tidak boleh disahkan.
     */
    public function tandatangani(Request $request, Notulensi $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if ($record->daftarHadir()->count() === 0) {
            return back()->withErrors([
                'tte' => 'Daftar hadir masih kosong. Notulensi tidak dapat ditandatangani sebelum ada peserta tercatat.',
            ]);
        }

        if ($record->dokumentasi()->count() === 0) {
            return back()->withErrors([
                'tte' => 'Dokumentasi rapat belum ada. Unggah minimal satu berkas dokumentasi.',
            ]);
        }

        $user = $request->user();

        if (! $user->signature_private_key) {
            \App\Services\DigitalSignatureService::generateKeyPair($user);
            $user->refresh();
        }

        $isi = $record->agenda.'|'.$record->tanggal.'|'.$record->isi_notulensi;
        $signature = \App\Services\DigitalSignatureService::sign($user, $isi);

        if ($signature === null) {
            return back()->withErrors(['tte' => 'Gagal membuat tanda tangan digital.']);
        }

        $record->forceFill([
            'signature_hash' => $signature,
            'signed_at' => now(),
            'signed_by' => $user->id,
            'qr_code' => (string) Str::uuid(),
            'status' => 'Approved',
            'approved_by' => $record->approved_by ?? $user->id,
            'approved_at' => $record->approved_at ?? now(),
        ])->saveQuietly();

        \App\Models\ApprovalHistory::catat($record, 'ditandatangani', $user, [
            'signature_hash' => $signature,
            'catatan' => 'Notulensi rapat disahkan',
        ]);

        return back()->with('status', 'Notulensi ditandatangani. Tautan verifikasi siap dibagikan.');
    }

    /** Verifikasi publik keaslian notulensi. */
    public function verifikasi(string $qr): View
    {
        $notulensi = Notulensi::query()->where('qr_code', $qr)->first();

        $sah = false;

        if ($notulensi && $notulensi->signature_hash) {
            $isi = $notulensi->agenda.'|'.$notulensi->tanggal.'|'.$notulensi->isi_notulensi;
            $penanda = \App\Models\User::find($notulensi->signed_by);
            $publik = $penanda?->signature_public_key;

            $sah = $publik
                ? \App\Services\DigitalSignatureService::verify($isi, $notulensi->signature_hash, $publik)
                : false;
        }

        return view('notulensi.verifikasi', [
            'notulensi' => $notulensi,
            'sah' => $sah,
        ]);
    }

    /** Data kehadiran sebagai JSON (untuk halaman detail). */
    public function dataHadir(Notulensi $record): JsonResponse
    {
        // Data kehadiran memuat nama/jabatan peserta: sama dengan halaman detail,
        // hanya boleh dibaca pihak yang berhak melihat notulensi ini.
        $this->authorize('view', $record);

        return response()->json([
            'hadir' => $record->daftarHadir()->get(['nama', 'jabatan', 'unit', 'kehadiran', 'dikonfirmasi_pada']),
        ]);
    }
}
