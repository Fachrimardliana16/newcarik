<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Kebijakan master tata naskah dinas (kode masalah, keamanan, kecepatan,
 * jenis naskah). Keempatnya digabung satu policy karena aturannya sama:
 * hanya pengelola master yang boleh mengubah.
 */
class TataNaskahPolicy
{
    use HandlesAuthorization;

    private const IZIN = 'tata::naskah';

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_'.self::IZIN);
    }

    public function view(User $user): bool
    {
        return $user->can('view_'.self::IZIN);
    }

    public function create(User $user): bool
    {
        return $user->can('create_'.self::IZIN);
    }

    public function update(User $user): bool
    {
        return $user->can('update_'.self::IZIN);
    }

    public function delete(User $user): bool
    {
        return $user->can('delete_'.self::IZIN);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_'.self::IZIN);
    }

    public function restore(User $user): bool
    {
        return $user->can('restore_'.self::IZIN);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_'.self::IZIN);
    }

    public function forceDelete(User $user): bool
    {
        return $user->can('force_delete_'.self::IZIN);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_'.self::IZIN);
    }

    public function replicate(User $user): bool
    {
        return $user->can('replicate_'.self::IZIN);
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_'.self::IZIN);
    }
}
