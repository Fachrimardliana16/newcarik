<?php

namespace App\Support;

use App\Models\ArsipDigital;
use App\Models\Disposisi;
use App\Models\NotaDinas;
use App\Models\Notulensi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Splaner;
use App\Models\User;
use App\Models\UserDelegation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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
     * SKKAD: tingkat keamanan naskah (bobot SkemaKlasifikasi).
     * SR=4, R=3, TK=2, B=1.
     */
    public static function clearanceLevel(User $user): int
    {
        if (self::seesEverything($user) || $user->hasRole('direktur')) {
            return 4;
        }

        if ($user->hasAnyRole(['sekretaris', 'kepala_bagian'])) {
            return 3;
        }

        if ($user->hasAnyRole(['kepala_sub_bagian', 'staff'])) {
            return 2;
        }

        return 1;
    }

    public static function sensitivityBobot(?string $code): int
    {
        $code = strtoupper(trim((string) $code));

        return match ($code) {
            'SR', 'SANGAT RAHASIA' => 4,
            'R', 'RAHASIA' => 3,
            'TK', 'TERBATAS', 'TERBATAS / KONFIDENSIAL', 'KONFIDENSIAL' => 2,
            default => 1,
        };
    }

    public static function canAccessSensitivity(?string $keamanan, ?string $sifat, User $user): bool
    {
        $level = self::clearanceLevel($user);

        if (self::sensitivityBobot($keamanan) > $level) {
            return false;
        }

        // Kolom sifat lama memakai "Rahasia" untuk tingkat rahasia.
        if (strcasecmp((string) $sifat, 'Rahasia') === 0 && $level < 3) {
            return false;
        }

        return true;
    }

    /**
     * Terapkan SKKAD (tingkat keamanan) pada query naskah.
     */
    private static function applyClearance(Builder $query, User $user): Builder
    {
        $level = self::clearanceLevel($user);

        if ($level < 4) {
            $allowedCodes = [1 => ['B'], 2 => ['B', 'TK'], 3 => ['B', 'TK', 'R']][$level] ?? ['B'];
            $allowedWords = [1 => ['BIASA', 'TERBUKA'], 2 => ['BIASA', 'TERBUKA', 'TERBATAS', 'TERBATAS / KONFIDENSIAL', 'KONFIDENSIAL'], 3 => ['BIASA', 'TERBUKA', 'TERBATAS', 'TERBATAS / KONFIDENSIAL', 'KONFIDENSIAL', 'RAHASIA']][$level] ?? ['BIASA'];

            if (DB::connection()->getDriverName() === 'pgsql') {
                $query->where(fn (Builder $q) => $q->whereRaw("coalesce(upper(keamanan), '') = ''")
                    ->orWhereRaw('upper(keamanan) = ANY(?)', ['{'.implode(',', $allowedCodes).'}']));
            } else {
                $query->where(function (Builder $q) use ($allowedCodes, $allowedWords) {
                    $q->whereNull('keamanan')->orWhere('keamanan', '');
                    foreach (array_merge($allowedCodes, $allowedWords) as $value) {
                        $q->orWhereRaw('upper(keamanan) = ?', [$value]);
                    }
                });
            }
        }

        if ($level < 3) {
            $query->where(fn (Builder $q) => $q->whereNull('sifat')
                ->orWhereRaw('lower(sifat) <> ?', ['rahasia']));
        }

        return $query;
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

        $query = $query->where(function (Builder $q) use ($user) {
            $q->where('created_by', $user->id)
                ->orWhere('tujuan_user_id', $user->id);

            if ($q->getModel() instanceof SuratKeluar) {
                $q->orWhere('verifikator_id', $user->id);
            }

            $q->orWhere(function (Builder $inner) use ($user) {
                    // Naskah keluar yang ditandatangani sendiri, atau yang
                    // kewenangan tanda tangannya sedang didelegasikan.
                    $inner->where('penandatangan_id', $user->id)
                        ->orWhereIn('penandatangan_id', self::delegatedSignerIds($user));
                })
                ->orWhereHas('tembusanUsers', function (Builder $inner) use ($user) {
                    $inner->where('users.id', $user->id);
                })
                ->orWhereHas('disposisis', function (Builder $inner) use ($user) {
                    $inner->where('kepada_user_id', $user->id);
                });
        });

        return self::applyClearance($query, $user);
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
                    || (int) $model->tujuan_user_id === $user->id
                    || ($model instanceof SuratKeluar && (int) $model->verifikator_id === $user->id),
                $model instanceof ArsipDigital => (int) $model->uploaded_by === $user->id,
                $model instanceof Disposisi => (int) $model->dari_user_id === $user->id
                    || (int) $model->kepada_user_id === $user->id,
                $model instanceof NotaDinas => (int) $model->created_by === $user->id
                    || (int) $model->tujuan_user_id === $user->id,
                $model instanceof Splaner => (int) $model->user_id === $user->id
                    || (int) $model->created_by === $user->id,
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

            $model instanceof Disposisi => (int) $model->dari_user_id === $user->id
                || (int) $model->kepada_user_id === $user->id,

            $model instanceof NotaDinas => (int) $model->created_by === $user->id
                || (int) $model->tujuan_user_id === $user->id
                || $model->tembusanUsers()->where('users.id', $user->id)->exists(),

            $model instanceof ArsipDigital => $model->uploaded_by === $user->id,

            $model instanceof Splaner => (int) $model->user_id === $user->id
                || (int) $model->created_by === $user->id
                || $model->participants()->where('users.id', $user->id)->exists()
                || ($model->suratMasuk && self::allows($model->suratMasuk, $user)),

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
