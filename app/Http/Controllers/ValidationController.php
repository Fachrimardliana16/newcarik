<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\SuratKeluar;
use App\Models\User;
use App\Services\DigitalSignatureService;

class ValidationController extends Controller
{
    public function validateNota(string $code)
    {
        $nota = \App\Models\NotaDinas::where('qr_code', $code)->firstOrFail();

        $isValid = false;
        $signer = $nota->actual_signer_id ? User::find($nota->actual_signer_id) : null;

        if ($nota->status === 'Disetujui' && $nota->signature_hash && $signer?->signature_public_key) {
            $isValid = DigitalSignatureService::verify(
                DigitalSignatureService::signingPayloadNota($nota),
                $nota->signature_hash,
                $signer->signature_public_key
            );
        }

        return view('validation-nota', [
            'nota' => $nota,
            'isValid' => $isValid,
        ]);
    }

    public function validateDocument(string $code)
    {
        $surat = SuratKeluar::where('qr_code', $code)->firstOrFail();

        // Rebuild the exact payload that was signed, then verify against the
        // PUBLIC key of whoever actually signed. Checking only the status would
        // let anyone who can write to the database hand out a "valid" QR for a
        // letter nobody signed, so the signature is the thing that proves it.
        $isValid = false;
        $signer = $surat->actual_signer_id ? User::find($surat->actual_signer_id) : null;

        if ($surat->status === 'Selesai' && $surat->signature_hash && $signer?->signature_public_key) {
            $isValid = DigitalSignatureService::verify(
                DigitalSignatureService::signingPayload($surat, $surat->signed_by_plh),
                $surat->signature_hash,
                $signer->signature_public_key
            );
        }

        return view('validation', [
            'surat' => $surat,
            'isValid' => $isValid,
        ]);
    }
}
