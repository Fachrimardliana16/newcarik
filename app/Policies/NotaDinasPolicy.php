<?php

namespace App\Policies;

use App\Models\NotaDinas;
use App\Models\User;
use App\Support\DocumentVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Kebijakan nota dinas.
 *
 * Sebelumnya berkas ini tidak ada, sehingga `Gate::authorize()` menolak SEMUA
 * akses ke nota dinas meski izin Spatie-nya dimiliki (403 pada formulir).
 */
class NotaDinasPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_nota::dinas');
    }

    public function view(User $user, NotaDinas $nota): bool
    {
        return $user->can('view_nota::dinas') && DocumentVisibility::allows($nota, $user);
    }

    public function create(User $user): bool
    {
        return $user->can('create_nota::dinas');
    }

    public function update(User $user, NotaDinas $nota): bool
    {
        return $user->can('update_nota::dinas') && DocumentVisibility::allows($nota, $user);
    }

    public function delete(User $user, NotaDinas $nota): bool
    {
        return $user->can('delete_nota::dinas') && DocumentVisibility::allows($nota, $user);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_nota::dinas');
    }

    public function restore(User $user, NotaDinas $nota): bool
    {
        return $user->can('restore_nota::dinas');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_nota::dinas');
    }

    public function forceDelete(User $user, NotaDinas $nota): bool
    {
        return $user->can('force_delete_nota::dinas');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_nota::dinas');
    }

    public function replicate(User $user, NotaDinas $nota): bool
    {
        return $user->can('replicate_nota::dinas');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_nota::dinas');
    }
}
