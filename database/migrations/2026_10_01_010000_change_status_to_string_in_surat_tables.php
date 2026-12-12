<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_keluars', function (Blueprint $table) {
            $table->string('status')->default('Draft')->change();
        });

        Schema::table('nota_dinas', function (Blueprint $table) {
            $table->string('status')->default('Draft')->change();
        });
    }

    public function down(): void
    {
        Schema::table('surat_keluars', function (Blueprint $table) {
            $table->enum('status', ['Draft', 'Menunggu TTD', 'Selesai', 'Terkirim'])->default('Draft')->change();
        });

        Schema::table('nota_dinas', function (Blueprint $table) {
            $table->enum('status', ['Draft', 'Menunggu Verifikasi', 'Menunggu Persetujuan', 'Disetujui', 'Ditolak', 'Dikembalikan'])->default('Draft')->change();
        });
    }
};
