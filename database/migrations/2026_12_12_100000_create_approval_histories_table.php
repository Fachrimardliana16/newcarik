<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak persetujuan naskah.
 *
 * Sebelumnya tidak ada riwayat sama sekali: siapa memajukan tahap, kapan, dan
 * dengan catatan apa hanya tersirat dari kolom signed_at / actual_signer_id.
 * Untuk aplikasi persuratan pemerintah (SRIKANDI/ANRI) jejak ini wajib.
 *
 * `document_*` dipakai karena satu tabel menampung surat masuk, surat keluar,
 * dan nota dinas sekaligus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_histories', function (Blueprint $table) {
            $table->id();

            $table->string('document_type', 60);
            $table->unsignedBigInteger('document_id');

            $table->unsignedBigInteger('from_status_id')->nullable();
            $table->unsignedBigInteger('to_status_id')->nullable();

            // Aksi: diajukan, disetujui, dikembalikan, ditandatangani, diteruskan.
            $table->string('aksi', 40);

            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();

            // Pelaksana harian: nama Plh bila ditandatangani atas nama pejabat.
            $table->string('plh_name', 150)->nullable();

            $table->text('catatan')->nullable();
            $table->string('signature_hash', 191)->nullable();

            $table->timestamp('terjadi_pada')->nullable();

            $table->timestamps();

            $table->index(['document_type', 'document_id'], 'acc_doc_idx');
            $table->index(['document_id', 'terjadi_pada'], 'acc_doc_waktu_idx');
            $table->index('actor_id', 'acc_actor_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_histories');
    }
};
