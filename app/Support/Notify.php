<?php

namespace App\Support;

use App\Models\User;

/**
 * Notifikasi lonceng tanpa Filament.
 *
 * Dulu observer dan perintah artisan memanggil Filament\Notifications\Notification,
 * yang menyimpan baris ke tabel `notifications` dengan struktur data tertentu dan
 * menyertakan Action (tombol) di dalam payload. Struktur payload di sini sengaja
 * dibuat sederhana dan stabil: judul, isi, warna, dan tautan.
 */
class Notify
{
    /**
     * Ubah teks notifikasi menjadi HTML aman.
     *
     * Pesan memakai penanda **tebal**; sebelumnya tanda bintang itu tampil
     * mentah di UI. Semua isi di-escape lebih dulu, jadi hanya penanda tebal
     * yang menghasilkan tag — bukan HTML dari pengguna.
     */
    public static function teksAman(?string $teks): string
    {
        $aman = e((string) $teks);

        return preg_replace('/\*\*(.+?)\*\*/s', '<strong class="font-semibold text-slate-800">$1</strong>', $aman) ?? $aman;
    }

    /**
     * @param  User|iterable<int, User|null>  $users
     */
    public static function send(
        User | iterable $users,
        string $title,
        ?string $body = null,
        string $color = 'primary',
        ?string $url = null,
        string $icon = 'bell',
    ): void {
        if ($users instanceof User) {
            $users = [$users];
        }

        foreach ($users as $user) {
            if (! $user instanceof User || $user->id === null) {
                continue;
            }

            $user->notify(new \App\Notifications\CarikNotification($title, $body, $color, $url, $icon));
        }
    }
}
