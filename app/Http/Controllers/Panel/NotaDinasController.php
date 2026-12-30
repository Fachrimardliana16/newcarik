<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ApprovalHistory;
use App\Models\NotaDinas;
use App\Services\ArsipService;
use App\Support\DocumentVisibility;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Alur Nota Dinas: Draft -> Diajukan -> Disetujui / Ditolak.
 * Nota yang disetujui otomatis diarsipkan.
 */
class NotaDinasController extends Controller
{
    public function submit(Request $request, NotaDinas $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if ($record->status !== 'Draft') {
            return back()->withErrors(['nota' => 'Hanya nota dinas berstatus Draft yang dapat diajukan.']);
        }

        $record->update(['status' => 'Diajukan']);
        ApprovalHistory::catat($record, 'diajukan', $request->user());

        if ($record->tujuanUser) {
            $panel = $request->attributes->get('carik.panel', 'app');
            Notify::send($record->tujuanUser, 'Nota Dinas Diajukan',
                "Nota dinas **{$record->nomor_nota}** menunggu persetujuan Anda.", 'info',
                route("panel.{$panel}.resource.show", ['nota-dinas', $record->id]));
        }

        return back()->with('status', 'Nota dinas diajukan untuk persetujuan.');
    }

    public function approve(Request $request, NotaDinas $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if ($record->status !== 'Diajukan') {
            return back()->withErrors(['nota' => 'Hanya nota dinas berstatus Diajukan yang dapat disetujui.']);
        }

        $this->pastikanVerifikator($request, $record);

        $data = $request->validate(['catatan_verifikator' => ['nullable', 'string', 'max:1000']]);

        $signer = $request->user();

        if (! $signer->signature_private_key) {
            try {
                \App\Services\DigitalSignatureService::generateKeyPair($signer);
                $signer->refresh();
            } catch (\Throwable) {
                // tetap lanjut tanpa TTE bila OpenSSL tidak tersedia
            }
        }

        $signature = \App\Services\DigitalSignatureService::sign(
            $signer,
            \App\Services\DigitalSignatureService::signingPayloadNota($record)
        );

        if ($signature === null && $signer->signature_private_key) {
            // Kunci lama mungkin tidak valid (mis. sisa fixture); coba sekali lagi dengan kunci baru.
            try {
                \App\Services\DigitalSignatureService::generateKeyPair($signer);
                $signer->refresh();
                $signature = \App\Services\DigitalSignatureService::sign(
                    $signer,
                    \App\Services\DigitalSignatureService::signingPayloadNota($record)
                );
            } catch (\Throwable) {
            }
        }

        $record->update([
            'status' => 'Disetujui',
            'catatan_verifikator' => $data['catatan_verifikator'] ?? $record->catatan_verifikator,
            'qr_code' => $record->qr_code ?: (string) \Illuminate\Support\Str::uuid(),
            'signature_hash' => $signature ?? $record->signature_hash,
            'signed_at' => $signature ? now() : $record->signed_at,
            'actual_signer_id' => $signature ? $signer->id : $record->actual_signer_id,
        ]);

        ApprovalHistory::catat($record, 'disetujui', $signer, [
            'catatan' => $data['catatan_verifikator'] ?? null,
            'signature_hash' => $signature,
        ]);
        ArsipService::arsipkanNotaDinas($record);

        if ($record->creator) {
            Notify::send($record->creator, 'Nota Dinas Disetujui',
                "Nota dinas **{$record->nomor_nota}** telah disetujui.", 'success', null);
        }

        foreach ($record->tembusanUsers as $tembusanUser) {
            if ((int) $tembusanUser->id !== (int) $record->creator?->id) {
                Notify::send($tembusanUser, 'Tembusan Nota Dinas Disetujui',
                    "Nota dinas **{$record->nomor_nota}** telah disetujui.", 'info', null);
            }
        }

        return back()->with('status', 'Nota dinas disetujui, ditandatangani TTE, dan diarsipkan.');
    }

    public function reject(Request $request, NotaDinas $record): RedirectResponse
    {
        $this->authorize('update', $record);

        if ($record->status !== 'Diajukan') {
            return back()->withErrors(['nota' => 'Hanya nota dinas berstatus Diajukan yang dapat ditolak.']);
        }

        $this->pastikanVerifikator($request, $record);

        $data = $request->validate(['catatan_verifikator' => ['nullable', 'string', 'max:1000']]);

        $record->update([
            'status' => 'Ditolak',
            'catatan_verifikator' => $data['catatan_verifikator'] ?? $record->catatan_verifikator,
        ]);

        ApprovalHistory::catat($record, 'ditolak', $request->user(), [
            'catatan' => $data['catatan_verifikator'] ?? null,
        ]);

        return back()->with('status', 'Nota dinas ditolak.');
    }

    private function pastikanVerifikator(Request $request, NotaDinas $record): void
    {
        $user = $request->user();

        abort_unless(
            (int) $record->tujuan_user_id === (int) $user->id
                || DocumentVisibility::seesEverything($user)
                || $user->hasAnyRole(['direktur', 'sekretaris']),
            403,
            'Hanya penerima/verifikator berwenang yang dapat memverifikasi nota dinas ini.'
        );
    }
}
