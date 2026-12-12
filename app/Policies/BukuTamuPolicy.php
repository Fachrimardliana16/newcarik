<?php

namespace App\Policies;

use App\Models\BukuTamu;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class BukuTamuPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user)
    {
        return $user->hasRole(['super_admin', 'admin']);
    }

    public function view(User $user, BukuTamu $bukuTamu)
    {
        return $user->hasRole(['super_admin', 'admin']);
    }

    public function create(User $user)
    {
        return $user->hasRole(['super_admin', 'admin']);
    }

    public function update(User $user, BukuTamu $bukuTamu)
    {
        return $user->hasRole(['super_admin', 'admin']);
    }

    public function delete(User $user, BukuTamu $bukuTamu)
    {
        return $user->hasRole(['super_admin', 'admin']);
    }

    public function deleteAny(User $user)
    {
        return $user->hasRole(['super_admin', 'admin']);
    }
}
