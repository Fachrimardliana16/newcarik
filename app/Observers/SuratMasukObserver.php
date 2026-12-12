<?php

namespace App\Observers;

use App\Models\Arsip;
use App\Models\KlasifikasiArsip;
use App\Models\SuratMasuk;
use App\Models\User;

class SuratMasukObserver
{
    /**
     * Handle the SuratMasuk "created" event.
     */
    public function created(SuratMasuk $suratMasuk): void
    {
        // A public submission must never depend on the role catalogue existing.
        // User::role() throws RoleDoesNotExist when 'admin' has not been seeded
        // yet, which turned a first-run install into a 500 on /input-surat-masuk.
        $admins = User::whereHas(
            'roles',
            fn ($query) => $query->whereIn('name', ['admin', 'super_admin'])
        )->get();

        \App\Support\Notify::send($admins, 'Surat Masuk Baru', "Surat baru masuk dari **{$suratMasuk->pengirim}** dengan nomor **{$suratMasuk->nomor_surat}**.", 'success', route('panel.admin.resource.show', ['resource' => 'surat-masuk', 'record' => $suratMasuk]));
    }

    /**
     * Handle the SuratMasuk "updated" event.
     */
    public function updated(SuratMasuk $suratMasuk): void
    {
        if ($suratMasuk->isDirty('status') && $suratMasuk->status === 'Selesai') {
            $this->archiveSuratMasuk($suratMasuk);
        }
    }

    protected function archiveSuratMasuk(SuratMasuk $suratMasuk): void
    {
        if (Arsip::where('surat_masuk_id', $suratMasuk->id)->exists()) {
            return;
        }

        $klasifikasi = KlasifikasiArsip::first();

        if ($klasifikasi) {
            Arsip::create([
                'klasifikasi_arsip_id' => $klasifikasi->id,
                'surat_masuk_id' => $suratMasuk->id,
                'nomor_arsip' => $suratMasuk->nomor_surat,
                'nama_berkas' => 'SM: '.$suratMasuk->perihal,
                'tingkat_perkembangan' => 'Asli',
                'sifat_arsip' => 'Biasa',
                'tanggal_cipta' => $suratMasuk->tanggal_surat ?? now(),
                'status_arsip' => 'Aktif',
                'file_path' => $suratMasuk->file_path,
                'lokasi_fisik' => 'Diarsipkan Otomatis',
            ]);
        }
    }
}
