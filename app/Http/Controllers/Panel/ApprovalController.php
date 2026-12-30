<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ApprovalHistory;
use App\Models\SuratKeluar;
use App\Support\StatusNaskah;
use App\Models\SuratMasuk;
use App\Services\DelegationService;
use App\Services\DigitalSignatureService;
use App\Support\ApprovalChain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Aksi ACC bertingkat dan tanda tangan elektronik.
 *
 * Aturan tahap TIDAK ditulis ulang di sini: semuanya bertanya ke
 * ApprovalChain, sumber yang sama yang dipakai penjaga di tingkat model.
 */
class ApprovalController extends Controller
{
    /**
     * Majukan naskah satu tahap. Model trait akan menolak lompatan.
     */
    public function advance(Request $request, SuratMasuk $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if (! ApprovalChain::canAdvance($record, $request->user())) {
            return back()->withErrors([
                'tahap' => 'Anda tidak berwenang memajukan naskah pada tahap ini.',
            ]);
        }

        $next = ApprovalChain::nextStatusId(ApprovalChain::stageOf($record->status_surat_id));

        if ($next === null) {
            return back()->withErrors(['tahap' => 'Naskah sudah berada di tahap terakhir.']);
        }

        $sebelum = $record->status_surat_id;

        $record->update(StatusNaskah::atribut($next));

        ApprovalHistory::catat($record, 'disetujui', $request->user(), [
            'from_status_id' => $sebelum,
            'to_status_id' => $next,
            'catatan' => $request->input('catatan'),
        ]);

        return back()->with('status', 'Tahap naskah dimajukan ke '.ApprovalChain::stageOf($next).'.');
    }

    /**
     * Tandatangani naskah dengan kunci privat penandatangan.
     */
    public function sign(Request $request, SuratKeluar $record): RedirectResponse
    {
        $this->authorize('update', $record);

        $request->validate(['plh' => ['nullable', 'boolean']]);

        $user = $request->user();

        // Yang menandatangani boleh pejabat yang ditunjuk, atau pelaksana harian
        // yang delegasinya sedang berlaku.
        $isSigner = $record->penandatangan_id === $user->id;
        $isDelegated = $record->penandatangan_id !== null
            && DelegationService::checkDelegation($record->penandatangan_id, $user->id);

        abort_unless($isSigner || $isDelegated, 403, 'Anda bukan penandatangan naskah ini.');

        // Yang menandatangani: pejabatnya sendiri, atau pelaksana harian (Plh).
        $signer = $user;
        $plhName = $isDelegated ? $user->name : null;

        if (! $signer->signature_private_key) {
            // Pengguna tidak bisa memperbaiki ini sendiri dan penyebabnya tidak
            // terlihat di layar: buatkan kunci sekali di sini.
            DigitalSignatureService::generateKeyPair($signer);
            $signer->refresh();

            if (! $signer->signature_private_key) {
                return back()->withErrors([
                    'tte' => 'Kunci tanda tangan digital gagal dibuat. Hubungi admin.',
                ]);
            }
        }

        $tahapSekarang = ApprovalChain::stageOf($record->status_surat_id);

        if ($tahapSekarang !== ApprovalChain::REVIEW) {
            return back()->withErrors([
                'tte' => 'Naskah hanya dapat ditandatangani pada tahap Review.',
            ]);
        }

        if ($record->verifikator_id && ! $record->verified_at) {
            return back()->withErrors([
                'tte' => 'Naskah harus diverifikasi oleh verifikator sebelum ditandatangani.',
            ]);
        }

        $signature = DigitalSignatureService::sign(
            $signer,
            DigitalSignatureService::signingPayload($record, $plhName)
        );

        if ($signature === null) {
            return back()->withErrors(['tte' => 'Gagal membuat tanda tangan digital.']);
        }

        $record->update([
            'signature_hash' => $signature,
            'signed_at' => now(),
            'actual_signer_id' => $signer->id,
            'signed_by_plh' => $plhName,
            ...StatusNaskah::atribut(ApprovalChain::nextStatusId($tahapSekarang)),
        ]);

        ApprovalHistory::catat($record, 'ditandatangani', $signer, [
            'plh_name' => $plhName,
            'signature_hash' => $signature,
        ]);

        return back()->with('status', 'Naskah berhasil ditandatangani'.($plhName ? ' (Plh)' : '').'.');
    }


    /**
     * Verifikasi naskah surat keluar oleh verifikator (sebelum TTE).
     */
    public function verify(Request $request, SuratKeluar $record): RedirectResponse
    {
        $this->authorize('update', $record);

        $user = $request->user();

        if ($record->verifikator_id) {
            abort_unless(
                (int) $record->verifikator_id === (int) $user->id || \App\Support\DocumentVisibility::seesEverything($user),
                403,
                'Hanya verifikator yang ditunjuk dapat memverifikasi naskah ini.'
            );
        } else {
            abort_unless(
                \App\Support\DocumentVisibility::seesEverything($user) || $user->hasAnyRole(['sekretaris', 'direktur']),
                403,
                'Verifikasi hanya dapat dilakukan verifikator, sekretaris, atau direktur.'
            );
        }

        if ($record->verified_at) {
            return back()->withErrors(['verifikasi' => 'Naskah ini sudah diverifikasi.']);
        }

        $data = $request->validate(['catatan_verifikasi' => ['nullable', 'string', 'max:1000']]);

        $record->update([
            'verified_by_id' => $user->id,
            'verified_at' => now(),
            'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
            'status' => $record->status === 'Menunggu Verifikasi' ? 'Menunggu TTD' : $record->status,
        ]);

        ApprovalHistory::catat($record, 'diverifikasi', $user, [
            'catatan' => $data['catatan_verifikasi'] ?? null,
        ]);

        if ($record->penandatangan && $record->penandatangan->id !== $user->id) {
            \App\Support\Notify::send($record->penandatangan, 'Surat Menunggu TTD',
                "Surat **{$record->nomor_surat}** telah diverifikasi dan menunggu tanda tangan Anda.", 'info', null);
        }

        return back()->with('status', 'Naskah berhasil diverifikasi dan siap ditandatangani.');
    }

    /**
     * Catat pengiriman surat keluar yang sudah ditandatangani.
     */
    public function kirim(Request $request, SuratKeluar $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if (empty($record->signature_hash) || empty($record->signed_at)) {
            return back()->withErrors(['kirim' => 'Surat harus ditandatangani TTE sebelum dikirim.']);
        }

        $data = $request->validate([
            'sent_to' => ['required', 'string', 'max:255'],
            'delivery_method' => ['required', 'in:Surat,Email,Kurir,Faksimili,Sistem Internal'],
        ]);

        $sentId = \App\Models\StatusSurat::whereRaw('lower(nama) = ?', ['sent'])->value('id');

        $record->forceFill(array_merge([
            'sent_at' => now(),
            'sent_to' => $data['sent_to'],
            'delivery_method' => $data['delivery_method'],
        ], $sentId ? ['status_surat_id' => $sentId, 'status' => 'Terkirim'] : ['status' => 'Terkirim']));
        $record->status_surat_id = $sentId ?? $record->status_surat_id;
        $record->saveQuietly();

        ApprovalHistory::catat($record, 'dikirim', $request->user(), [
            'catatan' => $data['delivery_method'].' ke '.$data['sent_to'],
        ]);

        return back()->with('status', 'Pengiriman surat berhasil dicatat.');
    }

    /**
     * Kembalikan naskah ke penulis (Revisi).
     */
    public function return(Request $request, SuratKeluar $record): RedirectResponse
    {
        $this->authorize('update', $record);

        $request->validate(['alasan' => ['required', 'string', 'max:1000']]);

        // Penanda tangan (atau Plh-nya) saja yang boleh mengembalikan.
        $user = $request->user();
        $isSigner = $record->penandatangan_id === $user->id;
        $isPlh = $record->penandatangan_id !== null
            && DelegationService::checkDelegation($record->penandatangan_id, $user->id);

        abort_unless(
            $isSigner || $isPlh || \App\Support\DocumentVisibility::seesEverything($user),
            403,
            'Hanya penandatangan yang boleh mengembalikan naskah.'
        );

        // Kembalikan ke tahap Draft supaya penulis bisa memperbaiki lalu
        // mengajukan ulang. Tanpa ini naskah tetap di tahap Review dan tidak
        // pernah bisa diajukan kembali.
        $draftId = \App\Models\StatusSurat::whereRaw('lower(nama) = ?', ['draft'])->value('id');

        $record->forceFill([
            'status' => 'Revisi',
            'status_surat_id' => $draftId,
            'catatan_revisi' => (string) $request->string('alasan'),
            'signature_hash' => null,
            'signed_at' => null,
            'actual_signer_id' => null,
            'signed_by_plh' => null,
        ]);

        // forceFill + save agar penjaga rantai tahap tidak menolak mundur ke Draft.
        $record->status_surat_id = $draftId;
        $record->saveQuietly();

        ApprovalHistory::catat($record, 'dikembalikan', $user, [
            'catatan' => (string) $request->string('alasan'),
            'to_status_id' => $record->status_surat_id,
        ]);

        return back()->with('status', 'Naskah dikembalikan ke Draft untuk revisi.');
    }

    /**
     * Kembalikan Surat Masuk (Dikembalikan) kepada pencatat/sekretariat.
     * Jika surat berasal dari registrasi Surat Keluar internal, surat keluar
     * pengirim ikut dikembalikan ke status Revisi/Draft.
     */
    public function returnMasuk(Request $request, SuratMasuk $record): RedirectResponse
    {
        $this->authorize('update', $record);

        $request->validate(['alasan' => ['required', 'string', 'max:1000']]);

        $user = $request->user();

        abort_unless(
            \App\Support\DocumentVisibility::seesEverything($user) || $user->hasRole('sekretaris'),
            403,
            'Hanya sekretaris atau direksi yang boleh mengembalikan surat masuk.'
        );

        $alasan = (string) $request->string('alasan');
        $draftId = \App\Models\StatusSurat::whereRaw('lower(nama) = ?', ['draft'])->value('id');

        $record->forceFill([
            'status' => 'Dikembalikan',
            'status_surat_id' => $draftId,
        ]);
        $record->status_surat_id = $draftId;
        $record->saveQuietly();

        ApprovalHistory::catat($record, 'dikembalikan', $user, [
            'catatan' => $alasan,
            'to_status_id' => $draftId,
        ]);

        if ($record->surat_keluar_id) {
            $suratKeluar = SuratKeluar::find($record->surat_keluar_id);

            if ($suratKeluar) {
                $suratKeluar->forceFill([
                    'status' => 'Revisi',
                    'status_surat_id' => $draftId,
                    'catatan_revisi' => $alasan,
                    'signature_hash' => null,
                    'signed_at' => null,
                    'actual_signer_id' => null,
                    'signed_by_plh' => null,
                ]);
                $suratKeluar->status_surat_id = $draftId;
                $suratKeluar->saveQuietly();

                ApprovalHistory::catat($suratKeluar, 'dikembalikan', $user, [
                    'catatan' => $alasan,
                    'to_status_id' => $draftId,
                ]);
            }
        }

        return back()->with('status', 'Surat masuk dikembalikan untuk revisi.');
    }
}
