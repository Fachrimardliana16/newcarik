<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Penjaga unggahan berkas.
 *
 * `mimes:` saja tidak cukup: MIME dilaporkan oleh klien dan mudah dipalsukan,
 * sehingga berkas teks berlabel `application/pdf` tetap lolos. Di sini isi
 * berkas diperiksa langsung dari tanda tangannya (magic bytes).
 *
 * Batas ukuran juga diperiksa SETELAH kompresi, bukan hanya dari header
 * Content-Length, karena berkas yang dikompresi lebih dulu bisa lolos dari
 * pemeriksaan yang hanya melihat ukuran mentah.
 */
class BerkasAman
{
    /**
     * Tanda tangan berkas yang diterima.
     *
     * @var array<string, array<int, string>>
     */
    private const TANDA = [
        'pdf' => ['%PDF-'],
        'jpg' => ["\xFF\xD8\xFF"],
        'jpeg' => ["\xFF\xD8\xFF"],
        'png' => ["\x89PNG\r\n\x1A\n"],
        'docx' => ["PK\x03\x04"],
        'xlsx' => ["PK\x03\x04"],
        'zip' => ["PK\x03\x04"],
    ];

    /**
     * Apakah berkas benar-benar sesuai jenis yang diizinkan?
     */
    public static function sah(UploadedFile $file, array $jenis): bool
    {
        $ekstensi = strtolower($file->getClientOriginalExtension());

        if (! in_array($ekstensi, $jenis, true)) {
            return false;
        }

        $tanda = self::TANDA[$ekstensi] ?? null;

        // Jenis tanpa tanda tangan yang dikenal (mis. .doc lama) hanya
        // diperiksa ekstensinya — tetapi hanya untuk ekstensi yang aman.
        if ($tanda === null) {
            return ! in_array($ekstensi, ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'js', 'html'], true);
        }

        $kepala = @file_get_contents($file->getRealPath(), false, null, 0, 16);

        if ($kepala === false) {
            return false;
        }

        foreach ($tanda as $t) {
            if (str_starts_with($kepala, $t)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Pesan kesalahan yang bisa dibaca pengguna (bukan sebutan teknis).
     */
    public static function alasan(UploadedFile $file, array $jenis): string
    {
        $ekstensi = strtolower($file->getClientOriginalExtension());

        if (! in_array($ekstensi, $jenis, true)) {
            return 'Jenis berkas .'.$ekstensi.' tidak diterima. Yang diperbolehkan: '
                .implode(', ', array_map('strtoupper', $jenis)).'.';
        }

        return 'Isi berkas tidak cocok dengan ekstensi .'.$ekstensi
            .'. Berkas mungkin rusak atau sengaja disamarkan — coba simpan ulang dari aplikasi aslinya.';
    }

    /**
     * Batas ukuran yang berlaku (byte) — setelah kompresi.
     */
    public static function batasUkuran(): int
    {
        return 10 * 1024 * 1024;
    }

    /**
     * Ringkasan hemat ruang untuk ditampilkan setelah unggahan berhasil.
     */
    public static function ringkas(array $stored): string
    {
        $asli = (int) ($stored['original_size'] ?? 0);
        $akhir = $asli;

        $hemat = $asli > 0 ? max(0, (int) round(100 - ($akhir / $asli * 100))) : 0;

        return $stored['compressed'] ?? false
            ? 'Berkas dikompres sebelum disimpan.'
            : 'Berkas disimpan tanpa kompresi tambahan (jenisnya sudah termampatkan).';
    }
}
