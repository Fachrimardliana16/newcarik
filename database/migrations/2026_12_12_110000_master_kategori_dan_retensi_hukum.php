<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master kategori arsip + kategori nota dinas, lengkap dengan dasar hukumnya.
 *
 * Sebelumnya `kategori_nota_dinas` hanya punya (name, description) sehingga
 * DPB/BPU/Laporan Kerja tidak bisa dibedakan perlakuannya, dan
 * `klasifikasi_arsips` tidak menyimpan aturan retensi sama sekali — JRA-nya
 * harus dibuat manual satu per satu.
 *
 * Dasar hukum yang dipakai (retensi arsip):
 *  - UU 43/2009 Pasal 48: pencipta arsip wajib memiliki JRA.
 *  - Perka ANRI 13/2014 Pasal 5 ayat (3): pola retensi 2 / 5 / 10 tahun
 *      · 2 tahun  — nilai guna administrasi
 *      · 5 tahun  — nilai guna hukum, informasi, teknologi
 *      · 10 tahun — pertanggungjawaban keuangan, bukti pembukuan
 *  - Pedoman Penyusutan Arsip BUMN/BUMD (ANRI): retensi dipecah aktif
 *    (unit pengolah) dan inaktif (unit kearsipan), lalu keterangan
 *    Musnah / Dinilai Kembali / Permanen.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------------------------------------------------------- nota dinas
        Schema::table('kategori_nota_dinas', function (Blueprint $table) {
            $table->string('kode', 20)->nullable()->after('id');
            // Jenis nilai guna menentukan pola retensi bawaannya.
            $table->string('nilai_guna', 40)->nullable()->after('name');
            $table->string('klasifikasi_kode', 30)->nullable()->after('nilai_guna');
            $table->boolean('aktif')->default(true)->after('description');
        });

        // ------------------------------------------------------------- arsip
        Schema::table('klasifikasi_arsips', function (Blueprint $table) {
            $table->string('nilai_guna', 40)->nullable()->after('keterangan');
            // Pola retensi: 2 / 5 / 10 / permanen (Perka ANRI 13/2014).
            $table->unsignedSmallInteger('retensi_aktif')->nullable()->after('nilai_guna');
            $table->unsignedSmallInteger('retensi_inaktif')->nullable()->after('retensi_aktif');
            $table->string('nasib_akhir', 30)->nullable()->after('retensi_inaktif');
            // Rujukan aturan, mis. "Perka ANRI 13/2014".
            $table->string('dasar_hukum', 190)->nullable()->after('nasib_akhir');
        });

        Schema::table('jadwal_retensi_arsips', function (Blueprint $table) {
            $table->string('dasar_hukum', 190)->nullable()->after('keterangan_penyusutan');
        });

        // ------------------------------------------------- notulensi (online)
        // Daftar hadir online & dokumentasi rapat: fitur baru.
        if (! Schema::hasTable('notulensi_hadirs')) {
            Schema::create('notulensi_hadirs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('notulensi_id');
                // Kosong bila peserta menandai diri lewat tautan (daftar hadir online).
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('nama', 150);
                $table->string('jabatan', 150)->nullable();
                $table->string('unit', 150)->nullable();
                // hadir / izin / tidak hadir
                $table->string('kehadiran', 20)->default('hadir');
                // Tanda tangan hadir (data URL kanvas) + waktu konfirmasi.
                $table->text('tanda_tangan')->nullable();
                $table->timestamp('dikonfirmasi_pada')->nullable();
                $table->string('token', 64)->nullable();
                $table->timestamps();

                $table->index(['notulensi_id', 'user_id'], 'hadir_notulen_idx');
                $table->index('token', 'hadir_token_idx');
            });
        }

        if (! Schema::hasTable('notulensi_dokumentasis')) {
            Schema::create('notulensi_dokumentasis', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('notulensi_id');
                $table->string('file_path');
                $table->string('nama_asli')->nullable();
                $table->string('mime_type', 100)->nullable();
                $table->unsignedBigInteger('ukuran')->nullable();
                $table->string('keterangan', 190)->nullable();
                $table->unsignedBigInteger('diunggah_oleh')->nullable();
                $table->timestamps();

                $table->index('notulensi_id', 'dok_notulen_idx');
            });
        }

        // TTE untuk notulensi: sahkan oleh sekretaris/pimpinan.
        Schema::table('notulensis', function (Blueprint $table) {
            $table->string('signature_hash', 191)->nullable()->after('approved_at');
            $table->timestamp('signed_at')->nullable()->after('signature_hash');
            $table->unsignedBigInteger('signed_by')->nullable()->after('signed_at');
            $table->string('qr_code', 64)->nullable()->after('signed_by');
            // Tautan daftar hadir online yang bisa dibagikan.
            $table->string('token_hadir', 64)->nullable()->after('qr_code');
        });

        // ------------------------------------ tembusan berelasi ke pengguna
        Schema::table('tembusans', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notulensi_dokumentasis');
        Schema::dropIfExists('notulensi_hadirs');

        Schema::table('notulensis', function (Blueprint $table) {
            $table->dropColumn(['signature_hash', 'signed_at', 'signed_by', 'qr_code', 'token_hadir']);
        });

        Schema::table('tembusans', function (Blueprint $table) {
            $table->dropColumn('user_id');
        });

        Schema::table('kategori_nota_dinas', function (Blueprint $table) {
            $table->dropColumn(['kode', 'nilai_guna', 'klasifikasi_kode', 'aktif']);
        });

        Schema::table('klasifikasi_arsips', function (Blueprint $table) {
            $table->dropColumn(['nilai_guna', 'retensi_aktif', 'retensi_inaktif', 'nasib_akhir', 'dasar_hukum']);
        });

        Schema::table('jadwal_retensi_arsips', function (Blueprint $table) {
            $table->dropColumn('dasar_hukum');
        });
    }
};
