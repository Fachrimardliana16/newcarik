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
        Schema::create('buku_tamus', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->string('instansi_asal')->nullable();
            $table->string('no_hp')->nullable();
            $table->foreignId('tujuan_user_id')->constrained('users')->cascadeOnDelete();
            $table->text('keperluan');
            $table->dateTime('waktu_kunjungan');
            $table->enum('status', ['Menunggu', 'Diterima', 'Selesai', 'Ditolak'])->default('Menunggu');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buku_tamus');
    }
};
