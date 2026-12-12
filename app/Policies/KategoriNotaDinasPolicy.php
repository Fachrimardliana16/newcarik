<?php

namespace App\Policies;

use App\Models\KategoriNotaDinas;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Kebijakan kategori nota dinas (master data).
 *
 * Tanpa Policy, `Gate::authorize('viewAny', KategoriNotaDinas::class)` menolak
 * setiap akses sehingga halaman master kategori menjawab 403/302 meskipun izin
 * Spatie-nya dimiliki.
 */
class KategoriNotaDinasPolicy
{
    use HandlesAuthorization;

    private const SUBJEK = 'kategori::nota::dinas';

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_'.self::SUBJEK);
    }

    public function view(User $user, KategoriNotaDinas $kategori): bool
    {
        return $user->can('view_'.self::SUBJEK);
    }

    public function create(User $user): bool
    {
        return $user->can('create_'.self::SUBJEK);
    }

    public function update(User $user, KategoriNotaDinas $kategori): bool
    {
        return $user->can('update_'.self::SUBJEK);
    }

    public function delete(User $user, KategoriNotaDinas $kategori): bool
    {
        return $user->can('delete_'.self::SUBJEK);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_'.self::SUBJEK);
    }

    public function restore(User $user, KategoriNotaDinas $kategori): bool
    {
        return $user->can('restore_'.self::SUBJEK);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_'.self::SUBJEK);
    }

    public function forceDelete(User $user, KategoriNotaDinas $kategori): bool
    {
        return $user->can('force_delete_'.self::SUBJEK);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_'.self::SUBJEK);
    }

    public function replicate(User $user, KategoriNotaDinas $kategori): bool
    {
        return $user->can('replicate_'.self::SUBJEK);
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_'.self::SUBJEK);
    }
}
