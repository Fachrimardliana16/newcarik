<?php

namespace App\Observers;

use App\Models\Arsip;
use App\Models\KlasifikasiArsip;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\ArsipService;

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

        if ($suratMasuk->tujuan_user_id && ! $admins->contains('id', $suratMasuk->tujuan_user_id)) {
            $tujuan = User::find($suratMasuk->tujuan_user_id);

            if ($tujuan) {
                $admins = $admins->push($tujuan);
            }
        }

        \App\Support\Notify::send($admins, 'Surat Masuk Baru', "Surat baru masuk dari **{$suratMasuk->pengirim}** dengan nomor **{$suratMasuk->nomor_surat}**.", 'success', route('panel.admin.resource.show', ['resource' => 'surat-masuk', 'record' => $suratMasuk]));
    }

    /**
     * Handle the SuratMasuk "updated" event.
     */
    public function updated(SuratMasuk $suratMasuk): void
    {
        if ($suratMasuk->isDirty('status') && $suratMasuk->status === 'Selesai') {
            ArsipService::arsipkanSuratMasuk($suratMasuk);
        }
    }

}
