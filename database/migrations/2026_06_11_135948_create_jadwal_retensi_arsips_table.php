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
        Schema::create('jadwal_retensi_arsips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('klasifikasi_arsip_id')->constrained('klasifikasi_arsips')->cascadeOnDelete();
            $table->integer('retensi_aktif')->comment('Dalam Tahun');
            $table->integer('retensi_inaktif')->comment('Dalam Tahun');
            $table->enum('keterangan_penyusutan', ['Musnah', 'Permanen', 'Dinilai Kembali']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_retensi_arsips');
    }
};
