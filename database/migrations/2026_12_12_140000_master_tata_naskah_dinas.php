<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master tata naskah dinas — EMPAT tabel terpisah.
 *
 * Sebelumnya keempat sumbu klasifikasi ditulis sebagai konstanta di
 * `App\Support\SkemaKlasifikasi`, sehingga menambah kode masalah atau
 * mengubah tenggat "Segera" menuntut sunting kode lalu deploy. Sekarang
 * masing-masing berdiri sebagai tabel master yang dapat dikelola admin.
 *
 * Dipisah per jenis karena tiap sumbu punya kolom khasnya sendiri:
 *   - kode_masalahs      : kode, nama, keterangan, urutan
 *   - tingkat_keamanans  : kode, nama, bobot, akibat
 *   - kecepatan_naskahs  : kode, nama, jam, keterangan
 *   - jenis_naskahs      : kode, nama, kelompok, keterangan
 *
 * Nilai pada surat disimpan sebagai KODE (bukan foreign key) supaya naskah
 * lama tetap terbaca meskipun master dinonaktifkan atau diganti namanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kode_masalahs')) {
            Schema::create('kode_masalahs', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 20)->unique();   // HK/000
                $table->string('nama', 100);            // Hukum / Umum
                $table->string('kelompok', 30)->default('fasilitatif'); // fasilitatif|substantif
                $table->string('keterangan', 255)->nullable();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tingkat_keamanans')) {
            Schema::create('tingkat_keamanans', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 5)->unique();    // SR, R, TK, B
                $table->string('nama', 60);             // Sangat Rahasia
                // Bobot menentukan urutan akses; makin besar makin ketat.
                $table->unsignedTinyInteger('bobot')->default(1);
                $table->string('akibat', 255)->nullable(); // akibat bila terbuka
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('kecepatan_naskahs')) {
            Schema::create('kecepatan_naskahs', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 30)->unique();   // SEGERA
                $table->string('nama', 60);             // Segera
                // Tenggat penanganan dalam jam (24 / 48 / 120).
                $table->unsignedSmallInteger('jam')->default(120);
                $table->string('keterangan', 255)->nullable();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('jenis_naskahs')) {
            Schema::create('jenis_naskahs', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 40)->unique();   // surat-dinas
                $table->string('nama', 80);             // Surat Dinas
                // Arahan | Korespondensi Internal | Korespondensi Eksternal | Khusus
                $table->string('kelompok', 40)->default('Korespondensi Eksternal');
                $table->string('keterangan', 255)->nullable();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_naskahs');
        Schema::dropIfExists('kecepatan_naskahs');
        Schema::dropIfExists('tingkat_keamanans');
        Schema::dropIfExists('kode_masalahs');
    }
};
