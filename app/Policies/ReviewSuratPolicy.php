<?php

namespace App\Policies;

use App\Models\ReviewSurat;
use App\Models\User;
use App\Support\DocumentVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class ReviewSuratPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_review::surat');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ReviewSurat $reviewSurat): bool
    {
        return $user->can('view_review::surat')
            && DocumentVisibility::allows($reviewSurat, $user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_review::surat');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ReviewSurat $reviewSurat): bool
    {
        return $user->can('update_review::surat')
            && DocumentVisibility::allows($reviewSurat, $user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ReviewSurat $reviewSurat): bool
    {
        return $user->can('delete_review::surat')
            && DocumentVisibility::allows($reviewSurat, $user);
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_review::surat');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, ReviewSurat $reviewSurat): bool
    {
        return $user->can('force_delete_review::surat')
            && DocumentVisibility::allows($reviewSurat, $user);
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_review::surat');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, ReviewSurat $reviewSurat): bool
    {
        return $user->can('restore_review::surat')
            && DocumentVisibility::allows($reviewSurat, $user);
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_review::surat');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, ReviewSurat $reviewSurat): bool
    {
        return $user->can('replicate_review::surat')
            && DocumentVisibility::allows($reviewSurat, $user);
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_review::surat');
    }
}
