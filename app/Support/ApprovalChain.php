<?php

namespace App\Support;

use App\Models\StatusSurat;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Rantai persetujuan (ACC bertingkat) naskah dinas.
 *
 * Sebelum ini tahap naskah hanya berupa angka di `status_surat_id` yang bisa
 * diubah siapa saja yang punya izin `update_*`. Pemegang izin `update` bisa
 * melompat dari Draft langsung ke Sent tanpa pernah melewati Review atau tanda
 * tangan, sehingga seluruh rantai ACC tidak punya arti keamanan.
 *
 * Di sini tahap didefinisikan sekali, dan hanya transisi ke tahap BERIKUTNYA
 * yang diizinkan untuk peran yang berwenang pada tahap itu.
 */
class ApprovalChain
{
    /** Nama tahap sesuai isi tabel status_surats (urutan: draft..archived). */
    public const DRAFT = 'draft';
    public const REVIEW = 'review';
    public const SIGNED = 'signed';
    public const SENT = 'sent';
    public const ARCHIVED = 'archived';

    /** Urutan tahap; indeks+1 dipakai sebagai peringkat. */
    public const STAGES = [self::DRAFT, self::REVIEW, self::SIGNED, self::SENT, self::ARCHIVED];

    /**
     * Peran yang boleh memindahkan naskah DARI satu tahap ke tahap berikutnya.
     *
     * Kuncinya adalah tahap asal.
     *
     * @var array<string, array<int, string>>
     */
    public const ACTORS = [
        self::DRAFT => ['staff', 'sekretaris', 'kepala_sub_bagian', 'kepala_bagian', 'admin', 'super_admin'],
        self::REVIEW => ['kepala_bagian', 'kepala_sub_bagian', 'direktur', 'admin', 'super_admin'],
        self::SIGNED => ['sekretaris', 'admin', 'super_admin'],
        self::SENT => ['admin', 'super_admin'],
    ];

    /**
     * Kewenangan memajukan naskah diturunkan dari BAGAN ORGANISASI, bukan dari
     * daftar peran tetap di atas.
     *
     * Naskah dibuat oleh seseorang (created_by). Rantai persetujuannya dihitung
     * dari pohon unit orang itu (RantaiPersetujuan). Yang berwenang memajukan
     * tahap adalah pejabat pada jenjang yang sesuai dengan tahap sekarang —
     * bukan sekadar siapa pun yang memegang peran tertentu. Dengan begitu staf
     * di Sub Bagian 3 tidak bisa menyetujui naskah staf di Sub Bagian 1.
     */
    public static function pejabatTahap(Model $record, User $user): bool
    {
        $pengaju = $record->creator ?? null;

        if (! $pengaju) {
            return false;
        }

        $jalur = RantaiPersetujuan::jalurUntuk($pengaju);
        $tahap = self::stageOf($record->status_surat_id ?? null);

        // Tahap Review disetujui berjenjang: kasubbag lalu kabag, lalu direktur.
        $sesuaiTahap = match ($tahap) {
            self::DRAFT => array_slice($jalur, 0, 1),
            self::REVIEW => $jalur,
            self::SIGNED => array_slice($jalur, -1),
            default => [],
        };

        return collect($sesuaiTahap)->contains('user_id', $user->id);
    }

    public static function stageOf(?int $statusSuratId): ?string
    {
        if ($statusSuratId === null) {
            return null;
        }

        $name = StatusSurat::whereKey($statusSuratId)->value('nama');

        return $name ? strtolower((string) $name) : null;
    }

    public static function rank(?string $stage): int
    {
        $index = array_search($stage, self::STAGES, true);

        return $index === false ? 0 : $index;
    }

    /**
     * Tahap berikutnya yang sah, atau null bila sudah di ujung rantai.
     */
    public static function nextStage(?string $current): ?string
    {
        $rank = self::rank($current);

        return self::STAGES[$rank + 1] ?? null;
    }

    public static function nextStatusId(?string $current): ?int
    {
        $next = self::nextStage($current);

        return $next ? StatusSurat::whereRaw('lower(nama) = ?', [$next])->value('id') : null;
    }

    /**
     * Apakah $user berwenang memajukan $record dari tahapnya sekarang?
     */
    public static function canAdvance(Model $record, User $user): bool
    {
        $current = self::stageOf($record->status_surat_id ?? null);

        if ($current === null || self::nextStage($current) === null) {
            return false;
        }

        if (DocumentVisibility::seesEverything($user)) {
            return true;
        }

        // Kewenangan mengikuti bagan organisasi pengaju naskah.
        return self::pejabatTahap($record, $user);
    }

    /**
     * Apakah perpindahan $from -> $to boleh dilakukan $user?
     *
     * Hanya satu langkah maju. Tidak ada lompatan, tidak ada mundur — kecuali
     * admin/super admin yang memang mengelola data.
     */
    public static function allowsTransition(Model $record, User $user, ?int $toStatusId): bool
    {
        $from = self::stageOf($record->status_surat_id ?? null);
        $to = self::stageOf($toStatusId);

        if ($from === $to) {
            return true;
        }

        if ($to === null) {
            return false;
        }

        if (DocumentVisibility::seesEverything($user)) {
            return true;
        }

        // Hanya satu langkah maju.
        if (self::rank($to) !== self::rank($from) + 1) {
            return false;
        }

        return self::canAdvance($record, $user);
    }

    /**
     * Daftar tahap yang boleh dituju $user dari keadaan sekarang.
     *
     * @return array<int, int> id status yang sah
     */
    public static function reachableStatusIds(Model $record, User $user): array
    {
        $current = self::stageOf($record->status_surat_id ?? null);

        if ($current === null) {
            return [];
        }

        $ids = [self::currentStatusId($current)];

        if (self::canAdvance($record, $user)) {
            $nextId = self::nextStatusId($current);
            if ($nextId !== null) {
                $ids[] = $nextId;
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    private static function currentStatusId(string $stage): ?int
    {
        return StatusSurat::whereRaw('lower(nama) = ?', [$stage])->value('id');
    }
}
