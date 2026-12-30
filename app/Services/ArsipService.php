<?php

namespace App\Services;

use App\Models\Arsip;
use App\Models\KlasifikasiArsip;
use App\Models\SuratKeluar;
use App\Models\NotaDinas;
use App\Models\SuratMasuk;

/**
 * Pengarsipan otomatis naskah yang sudah legal/final.
 * - Surat Keluar: hanya bila sudah ditandatangani elektronik (TTE).
 * - Surat Masuk: bila status sudah Selesai (tindak lanjut rampung).
 */
class ArsipService
{
    public static function arsipkanSuratMasuk(SuratMasuk $surat): ?Arsip
    {
        $existing = Arsip::where('surat_masuk_id', $surat->id)->first();
        if ($existing) {
            return $existing;
        }

        if ($surat->status !== 'Selesai') {
            return null;
        }

        $klas = self::klasifikasi($surat->klasifikasi_arsip_id, 'SM', 'Surat Masuk');

        return Arsip::create([
            'klasifikasi_arsip_id' => $klas->id,
            'surat_masuk_id' => $surat->id,
            'nomor_arsip' => self::nomorUnik($surat->nomor_surat, 'SM', $surat->id),
            'nama_berkas' => 'SM: '.$surat->perihal,
            'tingkat_perkembangan' => 'Asli',
            'sifat_arsip' => self::sifat($surat->keamanan ?? $surat->sifat),
            'tanggal_cipta' => $surat->tanggal_surat ?? now(),
            'status_arsip' => 'Aktif',
            'lokasi_fisik' => 'Diarsipkan Otomatis',
            'file_path' => $surat->file_path,
            'checksum' => self::checksum($surat->file_path, $surat->nomor_surat.'|'.$surat->perihal),
        ]);
    }

    public static function arsipkanSuratKeluar(SuratKeluar $surat): ?Arsip
    {
        $existing = Arsip::where('surat_keluar_id', $surat->id)->first();
        if ($existing) {
            return $existing;
        }

        // Legalisasi = sudah ditandatangani secara elektronik.
        if (empty($surat->signature_hash) || empty($surat->signed_at)) {
            return null;
        }

        $klas = self::klasifikasi($surat->klasifikasi_arsip_id, 'SK', 'Surat Keluar');

        return Arsip::create([
            'klasifikasi_arsip_id' => $klas->id,
            'surat_keluar_id' => $surat->id,
            'nomor_arsip' => self::nomorUnik($surat->nomor_surat, 'SK', $surat->id),
            'nama_berkas' => 'SK: '.$surat->perihal,
            'tingkat_perkembangan' => 'Asli',
            'sifat_arsip' => self::sifat($surat->keamanan ?? $surat->sifat),
            'tanggal_cipta' => $surat->tanggal_surat ?? now(),
            'status_arsip' => 'Aktif',
            'lokasi_fisik' => 'Diarsipkan Otomatis',
            'file_path' => $surat->file_path,
            'checksum' => self::checksum($surat->file_path, $surat->nomor_surat.'|'.$surat->perihal),
        ]);
    }

    public static function arsipkanNotaDinas(NotaDinas $nota): ?Arsip
    {
        $existing = Arsip::where('nota_dinas_id', $nota->id)->first();
        if ($existing) {
            return $existing;
        }

        // Legalisasi nota dinas = sudah disetujui verifikator/pimpinan.
        if ($nota->status !== 'Disetujui') {
            return null;
        }

        $kode = $nota->kategori?->klasifikasi_kode ?: 'ND';
        $klas = KlasifikasiArsip::where('kode', $kode)->first();
        $klas = self::klasifikasi($klas?->id, $kode, 'Nota Dinas');

        return Arsip::create([
            'klasifikasi_arsip_id' => $klas->id,
            'nota_dinas_id' => $nota->id,
            'nomor_arsip' => self::nomorUnik($nota->nomor_nota ?: 'ND-'.$nota->id, 'ND', $nota->id),
            'nama_berkas' => 'ND: '.$nota->perihal,
            'tingkat_perkembangan' => 'Asli',
            'sifat_arsip' => 'Biasa',
            'tanggal_cipta' => $nota->tanggal ?? now(),
            'status_arsip' => 'Aktif',
            'lokasi_fisik' => 'Diarsipkan Otomatis',
            'file_path' => $nota->file_path,
            'checksum' => self::checksum($nota->file_path, ($nota->nomor_nota ?: 'ND-'.$nota->id).'|'.$nota->perihal),
        ]);
    }

    private static function checksum(?string $filePath, string $fallback): string
    {
        $content = $filePath ? FileEncryptionService::decrypt($filePath) : null;

        return $content !== null
            ? hash('sha256', $content)
            : hash('sha256', $fallback);
    }

    private static function klasifikasi(?int $id, string $kode, string $nama): KlasifikasiArsip
    {
        if ($id && ($k = KlasifikasiArsip::find($id))) {
            return $k;
        }

        return KlasifikasiArsip::where('kode', $kode)->first()
            ?? KlasifikasiArsip::first()
            ?? KlasifikasiArsip::create([
                'kode' => $kode,
                'nama' => $nama,
                'keterangan' => 'Klasifikasi arsip otomatis',
                'level' => 1,
                'nilai_guna' => 'hukum',
                'retensi_aktif' => 2,
                'retensi_inaktif' => 3,
                'nasib_akhir' => 'Musnah',
            ]);
    }

    private static function nomorUnik(string $nomor, string $prefix, int $id): string
    {
        $base = $prefix.'/'.$nomor;
        $calon = $base;
        $i = 1;

        while (Arsip::where('nomor_arsip', $calon)->exists()) {
            $calon = $base.'-'.$id.($i > 1 ? '-'.$i : '');
            $i++;
        }

        return $calon;
    }

    private static function sifat(?string $nilai): string
    {
        return match (strtoupper((string) $nilai)) {
            'SR', 'SANGAT RAHASIA' => 'Sangat Rahasia',
            'R', 'RAHASIA' => 'Rahasia',
            'TK', 'TERBATAS' => 'Terbatas',
            default => 'Biasa',
        };
    }
}
