<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Empat sumbu klasifikasi naskah dinas pada surat masuk & surat keluar.
 *
 * Sebelumnya hanya ada `sifat` yang mencampur tingkat keamanan dengan
 * kecepatan penyampaian. Tata naskah dinas memisahkannya:
 *
 *  1. kode_fungsi     — kode masalah primer (HK/000, KU/900, …)
 *  2. keamanan        — SR / R / TK / B
 *  3. kecepatan       — Amat Segera / Segera / Biasa (menentukan tenggat)
 *  4. jenis_naskah    — arahan / korespondensi / khusus
 *
 * Surat masuk mempertahankan nomor asli pengirim di `nomor_surat`, sedangkan
 * kode klasifikasi instansi penerima disimpan terpisah di `kode_fungsi`.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['surat_masuks', 'surat_keluars'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) use ($tabel) {
                if (! Schema::hasColumn($tabel, 'kode_fungsi')) {
                    $table->string('kode_fungsi', 20)->nullable();
                }
                if (! Schema::hasColumn($tabel, 'keamanan')) {
                    $table->string('keamanan', 5)->nullable();
                }
                if (! Schema::hasColumn($tabel, 'kecepatan')) {
                    $table->string('kecepatan', 30)->nullable();
                }
                if (! Schema::hasColumn($tabel, 'jenis_naskah')) {
                    $table->string('jenis_naskah', 60)->nullable();
                }
                if (! Schema::hasColumn($tabel, 'tenggat')) {
                    $table->dateTime('tenggat')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['surat_masuks', 'surat_keluars'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropColumn(['kode_fungsi', 'keamanan', 'kecepatan', 'jenis_naskah', 'tenggat']);
            });
        }
    }
};
