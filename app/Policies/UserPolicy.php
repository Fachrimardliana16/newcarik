<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_user');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user): bool
    {
        return $user->can('view_user');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_user');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ?\App\Models\User $target = null): bool
    {
        return $user->can('update_user')
            && $this->bolehKelola($user, $target);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ?\App\Models\User $target = null): bool
    {
        return $user->can('delete_user')
            && $this->bolehKelola($user, $target);
    }

    /**
     * Penjaga hierarki: hanya super admin yang boleh menyentuh akun super admin,
     * dan tidak seorang pun boleh menghapus/mengubah akunnya sendiri lewat sini.
     */
    private function bolehKelola(User $user, ?\App\Models\User $target): bool
    {
        if (! $target) {
            return true;
        }

        if ($user->id === $target->id) {
            return false;
        }

        if ($target->hasRole('super_admin')) {
            return $user->hasRole('super_admin');
        }

        return true;
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_user');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user): bool
    {
        return $user->can('force_delete_user');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_user');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user): bool
    {
        return $user->can('restore_user');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_user');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function replicate(User $user): bool
    {
        return $user->can('replicate_user');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_user');
    }
}
