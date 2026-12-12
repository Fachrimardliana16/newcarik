<?php

namespace App\Support;

use App\Models\ArsipDigital;
use App\Models\Notulensi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Models\UserDelegation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu sumber kebenaran untuk "siapa boleh melihat naskah ini".
 *
 * Sebelum ini setiap Policy hasil generator shield hanya memeriksa
 * `$user->can('view_surat::keluar')` dan mengabaikan record-nya sama sekali,
 * sehingga pemegang izin apa pun bisa membuka naskah milik unit lain lewat URL
 * langsung (IDOR). Aturan visibilitasnya kini dikumpulkan di sini dan dipakai
 * oleh Policy maupun oleh FileAccessService, supaya tidak ada dua definisi
 * yang bisa berbeda diam-diam.
 */
class DocumentVisibility
{
    /**
     * Peran yang memang bertugas melihat lintas unit.
     *
     * Admin dan super admin mengelola sistem; direktur menandatangani dan
     * meninjau seluruh naskah. Peran lain hanya melihat lingkupnya sendiri.
     */
    public const CROSS_UNIT_ROLES = ['super_admin', 'admin', 'direktur'];

    public static function seesEverything(User $user): bool
    {
        foreach (self::CROSS_UNIT_ROLES as $role) {
            if ($user->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Batasi query ke naskah yang boleh dilihat $user.
     *
     * Menggantikan salinan aturan yang dulu hanya ada di dalam
     * FileAccessService::applyVisibility().
     */
    public static function scope(Builder $query, User $user): Builder
    {
        if (self::seesEverything($user)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('created_by', $user->id)
                ->orWhere('tujuan_user_id', $user->id)
                ->orWhere(function (Builder $inner) use ($user) {
                    // Naskah keluar yang ditandatangani sendiri, atau yang
                    // kewenangan tanda tangannya sedang didelegasikan.
                    $inner->where('penandatangan_id', $user->id)
                        ->orWhereIn('penandatangan_id', self::delegatedSignerIds($user));
                })
                ->orWhereHas('disposisis', function (Builder $inner) use ($user) {
                    $inner->where('kepada_user_id', $user->id);
                });
        });
    }

    /**
     * Apakah $user boleh membuka record $model?
     */
    public static function allows(Model $model, User $user, ?string $permission = null): bool
    {
        if ($permission !== null && ! $user->can($permission)) {
            return false;
        }

        if (self::seesEverything($user)) {
            return true;
        }

        // Model yang belum tersimpan tidak punya id untuk dicek lewat query;
        // nilainya dibaca langsung dari atribut yang sama.
        if ($model->getKey() === null) {
            return match (true) {
                $model instanceof SuratMasuk, $model instanceof SuratKeluar => (int) $model->created_by === $user->id
                    || (int) $model->tujuan_user_id === $user->id,
                $model instanceof ArsipDigital => (int) $model->uploaded_by === $user->id,
                default => true,
            };
        }

        return match (true) {
            $model instanceof SuratMasuk, $model instanceof SuratKeluar => self::scope(
                $model->newQuery()->whereKey($model->getKey()),
                $user,
            )->exists(),

            $model instanceof Notulensi => $model->status === 'Forwarded'
                && $model->sharedUsers()->where('user_id', $user->id)->exists(),

            $model instanceof ArsipDigital => $model->uploaded_by === $user->id,

            default => true,
        };
    }

    /**
     * @return array<int>
     */
    private static function delegatedSignerIds(User $user): array
    {
        return UserDelegation::where('delegate_user_id', $user->id)
            ->where('is_active', true)
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->pluck('user_id')
            ->all();
    }
}
