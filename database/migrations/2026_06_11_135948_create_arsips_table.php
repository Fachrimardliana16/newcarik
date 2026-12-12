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
        Schema::create('arsips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('klasifikasi_arsip_id')->constrained('klasifikasi_arsips')->cascadeOnDelete();
            $table->foreignId('surat_masuk_id')->nullable()->constrained('surat_masuks')->nullOnDelete();
            $table->foreignId('surat_keluar_id')->nullable()->constrained('surat_keluars')->nullOnDelete();
            $table->foreignId('nota_dinas_id')->nullable()->constrained('nota_dinas')->nullOnDelete();
            $table->string('nomor_arsip')->unique();
            $table->string('nama_berkas');
            $table->enum('tingkat_perkembangan', ['Asli', 'Tembusan', 'Salinan']);
            $table->enum('sifat_arsip', ['Biasa', 'Terbatas', 'Rahasia', 'Sangat Rahasia']);
            $table->date('tanggal_cipta');
            $table->enum('status_arsip', ['Aktif', 'Inaktif', 'Usul Musnah', 'Musnah', 'Permanen'])->default('Aktif');
            $table->string('lokasi_fisik')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arsips');
    }
};
