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
            ...StatusNaskah::atribut(ApprovalChain::nextStatusId(ApprovalChain::stageOf($record->status_surat_id))),
        ]);

        ApprovalHistory::catat($record, 'ditandatangani', $signer, [
            'plh_name' => $plhName,
            'signature_hash' => $signature,
        ]);

        return back()->with('status', 'Naskah berhasil ditandatangani'.($plhName ? ' (Plh)' : '').'.');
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
}
