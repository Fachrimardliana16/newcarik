<?php

namespace App\Observers;

use App\Models\Arsip;
use App\Models\KlasifikasiArsip;
use App\Models\SuratKeluar;
use App\Models\User;
use App\Services\ArsipService;
use App\Services\QrCodeService;
use Illuminate\Support\Str;

class SuratKeluarObserver
{
    /**
     * Handle the SuratKeluar "created" event.
     */
    public function creating(SuratKeluar $suratKeluar): void
    {
        // Generate UUID for unique public validation code if not exists
        if (empty($suratKeluar->qr_code)) {
            $suratKeluar->qr_code = (string) Str::uuid();
        }
    }

    /**
     * Handle the SuratKeluar "created" event.
     */
    public function created(SuratKeluar $suratKeluar): void
    {
        $this->generateQrImage($suratKeluar);

        // Notify Admins (Sekretaris will see it)
        $admins = User::whereHas(
            'roles',
            fn ($query) => $query->whereIn('name', ['admin', 'super_admin'])
        )->get();
        \App\Support\Notify::send($admins, 'Surat Keluar Dibuat', "Surat Keluar **{$suratKeluar->nomor_surat}** telah diregistrasi.", 'info', route('panel.app.resource.show', ['resource' => 'surat-keluar', 'record' => $suratKeluar]));
    }

    public function updated(SuratKeluar $suratKeluar): void
    {
        if ($suratKeluar->isDirty('qr_code') || ! $suratKeluar->file_path_qr) {
            $this->generateQrImage($suratKeluar);
        }

        if ($suratKeluar->isDirty(['status', 'signature_hash', 'signed_at'])
            && $suratKeluar->status === 'Selesai'
            && $suratKeluar->signature_hash
            && $suratKeluar->signed_at) {
            ArsipService::arsipkanSuratKeluar($suratKeluar);
        }
    }

    protected function generateQrImage(SuratKeluar $suratKeluar): void
    {
        if (empty($suratKeluar->qr_code)) {
            return;
        }

        $validationUrl = QrCodeService::getValidationUrl($suratKeluar->qr_code);
        $filename = 'qr-codes/'.$suratKeluar->id.'.png';

        QrCodeService::generate($validationUrl, $filename);
    }

}
