<?php

namespace App\Observers;

use App\Models\Arsip;
use App\Models\KlasifikasiArsip;
use App\Models\SuratKeluar;
use App\Models\User;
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

        if ($suratKeluar->isDirty('status') && $suratKeluar->status === 'Selesai') {
            $this->archiveSuratKeluar($suratKeluar);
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

    protected function archiveSuratKeluar(SuratKeluar $suratKeluar): void
    {
        if (Arsip::where('surat_keluar_id', $suratKeluar->id)->exists()) {
            return;
        }

        $klasifikasi = KlasifikasiArsip::first();

        if ($klasifikasi) {
            Arsip::create([
                'klasifikasi_arsip_id' => $klasifikasi->id,
                'surat_keluar_id' => $suratKeluar->id,
                'nomor_arsip' => $suratKeluar->nomor_surat,
                'nama_berkas' => 'SK: '.$suratKeluar->perihal,
                'tingkat_perkembangan' => 'Asli',
                'sifat_arsip' => 'Biasa',
                'tanggal_cipta' => $suratKeluar->tanggal_surat ?? now(),
                'status_arsip' => 'Aktif',
                'file_path' => $suratKeluar->file_path_pdf,
                'lokasi_fisik' => 'Diarsipkan Otomatis',
            ]);
        }
    }
}
