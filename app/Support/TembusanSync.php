<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Menautkan teks bebas tembusan ke akun pengguna.
 * Nama dicocokkan (tanpa peduli huruf besar/kecil) dengan name, username, atau email.
 */
class TembusanSync
{
    /**
     * @return array<int, User> pengguna yang baru ditambahkan sebagai tembusan
     */
    public static function sync(Model $record, ?string $text): array
    {
        if (! method_exists($record, 'tembusanUsers')) {
            return [];
        }

        $before = $record->tembusanUsers()->pluck('users.id')->all();
        $ids = [];

        foreach (preg_split('/[,;\n]+/', (string) $text) ?: [] as $token) {
            $token = trim($token);

            if ($token === '') {
                continue;
            }

            $user = User::query()
                ->whereRaw('lower(name) = ?', [mb_strtolower($token)])
                ->orWhereRaw('lower(username) = ?', [mb_strtolower($token)])
                ->orWhereRaw('lower(email) = ?', [mb_strtolower($token)])
                ->first();

            if ($user) {
                $ids[] = $user->id;
            }
        }

        $record->tembusanUsers()->sync(array_values(array_unique($ids)));

        $baru = array_diff(array_values(array_unique($ids)), $before);

        return User::whereIn('id', $baru)->get()->all();
    }
}
