<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lampiran dokumen untuk surat masuk, surat keluar, dan nota dinas.
 *
 * Ketiganya sudah punya kolom `file_path` tetapi tidak pernah dipakai karena
 * formulirnya tidak menyediakan unggahan — dokumen tersimpan "polosan" tanpa
 * bukti pindai.
 *
 * Yang ditambahkan:
 *  - kolom metadata berkas (nama asli, mime, ukuran, hash) supaya berkas dapat
 *    diperiksa keutuhannya dan nama aslinya tidak hilang setelah enkripsi;
 *  - tabel `dokumen_lampirans` untuk LAMPIRAN TAMBAHAN (lebih dari satu berkas
 *    per dokumen) — satu surat sering datang dengan beberapa lampiran.
 *
 * Kompresi: berkas gambar/PDF dikompres sebelum disimpan (lihat
 * FileEncryptionService::store), dan metadata menyimpan ukuran sebelum-sesudah
 * agar penghematan ruang dapat diaudit.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['surat_masuks', 'surat_keluars', 'nota_dinas'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                if (! Schema::hasColumn($table->getTable(), 'original_name')) {
                    $table->string('original_name')->nullable();
                }
                if (! Schema::hasColumn($table->getTable(), 'mime_type')) {
                    $table->string('mime_type', 100)->nullable();
                }
                if (! Schema::hasColumn($table->getTable(), 'file_size')) {
                    $table->unsignedBigInteger('file_size')->nullable();
                }
                // Ukuran sebelum kompresi — untuk audit penghematan.
                if (! Schema::hasColumn($table->getTable(), 'file_size_asli')) {
                    $table->unsignedBigInteger('file_size_asli')->nullable();
                }
                if (! Schema::hasColumn($table->getTable(), 'file_hash')) {
                    $table->string('file_hash', 64)->nullable();
                }
            });
        }

        if (! Schema::hasTable('dokumen_lampirans')) {
            Schema::create('dokumen_lampirans', function (Blueprint $table) {
                $table->id();
                $table->string('dokumen_type', 80);
                $table->unsignedBigInteger('dokumen_id');

                $table->string('file_path');
                $table->string('original_name')->nullable();
                $table->string('mime_type', 100)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->unsignedBigInteger('file_size_asli')->nullable();
                $table->string('file_hash', 64)->nullable();
                $table->string('keterangan', 190)->nullable();
                $table->unsignedBigInteger('diunggah_oleh')->nullable();

                $table->timestamps();

                $table->index(['dokumen_type', 'dokumen_id'], 'lampiran_dokumen_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_lampirans');

        foreach (['surat_masuks', 'surat_keluars', 'nota_dinas'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropColumn(['original_name', 'mime_type', 'file_size', 'file_size_asli', 'file_hash']);
            });
        }
    }
};
