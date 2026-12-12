<?php

namespace App\Support;

use App\Models\StatusSurat;

/**
 * Satu sumber kebenaran untuk status naskah.
 *
 * Tabel surat punya DUA kolom status: `status` (teks) dan `status_surat_id`
 * (relasi ke tabel status_surats). Sebelumnya keduanya diperbarui oleh kode
 * yang berbeda sehingga saling bertentangan — naskah bisa ber-`status_surat_id`
 * Signed (3) sementara kolom `status` masih `Diterima`. Semua penulisan status
 * sekarang melewati kelas ini.
 */
class StatusNaskah
{
    /**
     * Padanan teks untuk setiap tahap di tabel status_surats.
     *
     * @var array<string, string>
     */
    private const TEKS = [
        'Draft' => 'Draft',
        'Review' => 'Review',
        'Signed' => 'Selesai',
        'Sent' => 'Terkirim',
        'Archived' => 'Diarsipkan',
    ];

    /**
     * Teks status untuk sebuah tahap (dipakai saat menulis kolom `status`).
     */
    public static function teks(?int $statusSuratId): ?string
    {
        if ($statusSuratId === null) {
            return null;
        }

        $nama = StatusSurat::query()->whereKey($statusSuratId)->value('nama');

        return $nama === null ? null : (self::TEKS[$nama] ?? $nama);
    }

    /**
     * Atribut yang harus ditulis agar kedua kolom tetap sinkron.
     *
     * @return array<string, mixed>
     */
    public static function atribut(?int $statusSuratId): array
    {
        $teks = self::teks($statusSuratId);

        return $teks === null
            ? ['status_surat_id' => $statusSuratId]
            : ['status_surat_id' => $statusSuratId, 'status' => $teks];
    }

    /**
     * Samakan kolom `status` pada SELURUH baris dengan tahapnya.
     *
     * @return int jumlah baris yang diperbaiki
     */
    public static function rapikan(string $tabel): int
    {
        $diperbaiki = 0;

        $tahap = StatusSurat::query()->pluck('nama', 'id');

        foreach ($tahap as $id => $nama) {
            $teks = self::TEKS[$nama] ?? $nama;

            $diperbaiki += \Illuminate\Support\Facades\DB::table($tabel)
                ->where('status_surat_id', $id)
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', $teks))
                ->update(['status' => $teks]);
        }

        return $diperbaiki;
    }
}
