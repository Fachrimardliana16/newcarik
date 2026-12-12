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
        Schema::table('surat_masuks', function (Blueprint $table) {
            $table->index('pengirim');
            $table->index('tanggal_surat');
            $table->index('status');
            $table->index('sifat');
            $table->index('perihal');
        });

        Schema::table('surat_keluars', function (Blueprint $table) {
            $table->index('tujuan');
            $table->index('tanggal_surat');
            $table->index('status');
            $table->index('sifat');
            $table->index('perihal');
        });

        Schema::table('disposisis', function (Blueprint $table) {
            $table->index('status');
            $table->index('prioritas');
            $table->index('batas_waktu');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surat_masuks', function (Blueprint $table) {
            $table->dropIndex(['pengirim']);
            $table->dropIndex(['tanggal_surat']);
            $table->dropIndex(['status']);
            $table->dropIndex(['sifat']);
            $table->dropIndex(['perihal']);
        });

        Schema::table('surat_keluars', function (Blueprint $table) {
            $table->dropIndex(['tujuan']);
            $table->dropIndex(['tanggal_surat']);
            $table->dropIndex(['status']);
            $table->dropIndex(['sifat']);
            $table->dropIndex(['perihal']);
        });

        Schema::table('disposisis', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['prioritas']);
            $table->dropIndex(['batas_waktu']);
        });
    }
};
