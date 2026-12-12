<?php

namespace App\Policies;

use App\Models\Notulensi;
use App\Models\User;
use App\Support\DocumentVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class NotulensiPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_notulensi');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Notulensi $notulensi): bool
    {
        return $user->can('view_notulensi')
            && DocumentVisibility::allows($notulensi, $user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_notulensi');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Notulensi $notulensi): bool
    {
        return $user->can('update_notulensi')
            && DocumentVisibility::allows($notulensi, $user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Notulensi $notulensi): bool
    {
        return $user->can('delete_notulensi')
            && DocumentVisibility::allows($notulensi, $user);
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_notulensi');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, Notulensi $notulensi): bool
    {
        return $user->can('force_delete_notulensi')
            && DocumentVisibility::allows($notulensi, $user);
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_notulensi');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, Notulensi $notulensi): bool
    {
        return $user->can('restore_notulensi')
            && DocumentVisibility::allows($notulensi, $user);
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_notulensi');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Notulensi $notulensi): bool
    {
        return $user->can('replicate_notulensi')
            && DocumentVisibility::allows($notulensi, $user);
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_notulensi');
    }
}
