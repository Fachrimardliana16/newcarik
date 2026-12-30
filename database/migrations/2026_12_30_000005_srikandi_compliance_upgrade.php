<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pemberkasan & penyusutan arsip + peminjaman arsip inaktif.
        Schema::table('arsips', function (Blueprint $table) {
            $table->string('rak')->nullable()->after('lokasi_fisik');
            $table->string('boks')->nullable()->after('rak');
            $table->dateTime('dipindahkan_pada')->nullable();
            $table->dateTime('musnah_pada')->nullable();
            $table->dateTime('diserahkan_pada')->nullable();
            $table->string('berita_acara_nomor')->nullable();
            $table->date('berita_acara_tanggal')->nullable();
            $table->text('berita_acara_catatan')->nullable();
        });

        Schema::create('arsip_peminjamans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arsip_id')->constrained('arsips')->cascadeOnDelete();
            $table->foreignId('peminjam_id')->constrained('users');
            $table->text('keperluan');
            $table->date('tanggal_pinjam');
            $table->date('rencana_kembali')->nullable();
            $table->date('tanggal_kembali')->nullable();
            $table->string('status')->default('Dipinjam'); // Dipinjam / Dikembalikan
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        // Tembusan tertaut akun pengguna (polymorphic untuk surat masuk/keluar/disposisi).
        Schema::create('document_tembusans', function (Blueprint $table) {
            $table->id();
            $table->string('tembusanable_type');
            $table->unsignedBigInteger('tembusanable_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['tembusanable_type', 'tembusanable_id', 'user_id'], 'doc_tembusan_unique');
        });

        // Alur surat keluar: verifikasi -> TTE -> kirim + hasil mail-merge DOCX.
        Schema::table('surat_keluars', function (Blueprint $table) {
            $table->foreignId('verifikator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->string('sent_to')->nullable();
            $table->string('delivery_method')->nullable();
            $table->string('dokumen_template_path')->nullable();
        });

        // Nota dinas: TTE/QR + tembusan.
        Schema::table('nota_dinas', function (Blueprint $table) {
            $table->string('qr_code')->nullable();
            $table->text('signature_hash')->nullable();
            $table->dateTime('signed_at')->nullable();
            $table->foreignId('actual_signer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('tembusan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('nota_dinas', function (Blueprint $table) {
            $table->dropColumn(['qr_code', 'signature_hash', 'signed_at', 'tembusan']);
            $table->dropConstrainedForeignId('actual_signer_id');
        });
        Schema::table('surat_keluars', function (Blueprint $table) {
            $table->dropColumn(['verified_at', 'catatan_verifikasi', 'sent_at', 'sent_to', 'delivery_method', 'dokumen_template_path']);
            $table->dropConstrainedForeignId('verifikator_id');
            $table->dropConstrainedForeignId('verified_by_id');
        });
        Schema::dropIfExists('document_tembusans');
        Schema::dropIfExists('arsip_peminjamans');
        Schema::table('arsips', function (Blueprint $table) {
            $table->dropColumn([
                'rak', 'boks', 'dipindahkan_pada', 'musnah_pada', 'diserahkan_pada',
                'berita_acara_nomor', 'berita_acara_tanggal', 'berita_acara_catatan',
            ]);
        });
    }
};
