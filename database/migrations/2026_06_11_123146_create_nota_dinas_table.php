<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('nota_dinas', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_nota')->unique()->nullable();
            $table->date('tanggal');
            $table->string('perihal');
            $table->foreignId('kategori_nota_dinas_id')->constrained('kategori_nota_dinas')->cascadeOnDelete();
            $table->enum('status', ['Draft', 'Menunggu Verifikasi', 'Menunggu Persetujuan', 'Disetujui', 'Ditolak', 'Dikembalikan'])->default('Draft');
            $table->text('isi_nota')->nullable();
            $table->string('file_path')->nullable();
            $table->text('catatan_verifikator')->nullable();

            $table->foreignId('tujuan_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nota_dinas');
    }
};
