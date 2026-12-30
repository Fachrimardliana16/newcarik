<?php

namespace App\Policies;

use App\Models\Arsip;
use App\Models\User;
use App\Support\DocumentVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Kebijakan Arsip (bukan ArsipDigital).
 *
 * Arsip adalah catatan retensi yang dibuat sistem dari naskah: hanya pengelola
 * arsip (admin/super admin) yang boleh mengubahnya, sementara pemilik naskah
 * boleh melihat arsip yang berasal dari naskahnya.
 */
class ArsipPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_arsip');
    }

    public function view(User $user, Arsip $arsip): bool
    {
        if (! $user->can('view_arsip')) {
            return false;
        }

        if (DocumentVisibility::seesEverything($user)) {
            return true;
        }

        // Arsip turunan: boleh dilihat bila naskah asalnya boleh dilihat.
        foreach ([$arsip->suratMasuk, $arsip->suratKeluar, $arsip->notaDinas] as $sumber) {
            if ($sumber && DocumentVisibility::allows($sumber, $user)) {
                return true;
            }
        }

        // Arsip tanpa naskah sumber (input manual) tidak punya pemilik naskah;
        // pemegang izin view_arsip boleh melihatnya.
        return empty($arsip->surat_masuk_id)
            && empty($arsip->surat_keluar_id)
            && empty($arsip->nota_dinas_id);
    }

    public function create(User $user): bool
    {
        return $user->can('create_arsip');
    }

    public function update(User $user, Arsip $arsip): bool
    {
        return $user->can('update_arsip') && $this->view($user, $arsip);
    }

    public function delete(User $user, Arsip $arsip): bool
    {
        // Arsip tidak punya kolom created_by; penjaga kepemilikan lewat view().
        return $user->can('delete_arsip') && $this->view($user, $arsip);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_arsip');
    }

    public function restore(User $user, Arsip $arsip): bool
    {
        return $user->can('restore_arsip');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_arsip');
    }

    public function forceDelete(User $user, Arsip $arsip): bool
    {
        return $user->can('force_delete_arsip');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_arsip');
    }

    public function replicate(User $user, Arsip $arsip): bool
    {
        return $user->can('replicate_arsip');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_arsip');
    }

}
