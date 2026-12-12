<?php

namespace App\Services;

use App\Models\ArsipDigital;
use App\Models\Notulensi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Models\UserDelegation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Resolves a raw storage path back to the model that owns it, then applies the
 * same per-user visibility rule the Filament App panel uses.
 *
 * Without this, /download-secure was an IDOR: any authenticated user (even the
 * lowest role) could pass an arbitrary ?path= and read an encrypted attachment
 * belonging to somebody else.
 */
class FileAccessService
{
    /**
     * Models that own an encrypted attachment, in resolution order.
     *
     * @var array<class-string<Model>>
     */
    private const OWNERS = [
        SuratMasuk::class,
        SuratKeluar::class,
        Notulensi::class,
        ArsipDigital::class,
    ];

    /**
     * IDs whose signing authority has been delegated to $user and is currently valid.
     *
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

    /**
     * Find the record owning $path that $user is allowed to read.
     *
     * Returns null when no model claims the path, or when the owning record
     * exists but is outside the user's visibility scope. The caller cannot
     * distinguish those two cases, which is deliberate: it avoids confirming
     * the existence of other users' documents.
     */
    public function resolveAuthorizedRecord(string $path, User $user): ?Model
    {
        foreach (self::OWNERS as $modelClass) {
            /** @var Model $model */
            $model = new $modelClass;

            $record = $model->newQuery()
                ->where('file_path', $path)
                ->tap(fn (Builder $query) => self::applyVisibility($modelClass, $query, $user))
                ->first();

            if ($record) {
                return $record;
            }
        }

        return null;
    }

    /**
     * Mirror the App panel's getEloquentQuery() scope per model.
     */
    private static function applyVisibility(string $modelClass, Builder $query, User $user): Builder
    {
        return match ($modelClass) {
            SuratMasuk::class => $query->where(function (Builder $q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhere(function (Builder $inner) use ($user) {
                        $inner->where('tujuan_user_id', $user->id)
                            ->where('status', '!=', 'Menunggu Verifikasi');
                    })
                    ->orWhereHas('disposisis', function (Builder $inner) use ($user) {
                        $inner->where('kepada_user_id', $user->id);
                    });
            }),

            SuratKeluar::class => $query->where(function (Builder $q) use ($user) {
                $delegatedIds = self::delegatedSignerIds($user);

                $q->where('created_by', $user->id)
                    ->orWhere('penandatangan_id', $user->id)
                    ->orWhereIn('penandatangan_id', $delegatedIds)
                    ->orWhere(function (Builder $inner) use ($user) {
                        $inner->where('is_internal', true)
                            ->where('tujuan_user_id', $user->id);
                    })
                    ->orWhereHas('disposisis', function (Builder $inner) use ($user) {
                        $inner->where('kepada_user_id', $user->id);
                    });
            }),

            Notulensi::class => $query
                ->whereHas('sharedUsers', function (Builder $q) use ($user) {
                    $q->where('user_id', $user->id);
                })
                ->where('status', 'Forwarded'),

            ArsipDigital::class => $query->where('uploaded_by', $user->id),

            default => $query,
        };
    }
}
