<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('arsip_digitals', function (Blueprint $table) {
            $table->foreignId('klasifikasi_arsip_id')->nullable()->after('kategori')
                ->constrained('klasifikasi_arsips')->nullOnDelete();
            $table->string('tingkat_perkembangan')->default('Asli')->after('deskripsi');
            $table->string('sifat_arsip')->default('Biasa')->after('tingkat_perkembangan');
            $table->string('status_arsip')->default('Aktif')->after('sifat_arsip');
            $table->string('lokasi_fisik')->nullable()->after('status_arsip');
        });

        Schema::table('surat_masuks', function (Blueprint $table) {
            $table->text('tembusan')->nullable()->after('isi_ringkas');
        });

        Schema::table('disposisis', function (Blueprint $table) {
            $table->text('tembusan')->nullable()->after('instruksi');
        });
    }

    public function down(): void
    {
        Schema::table('arsip_digitals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('klasifikasi_arsip_id');
            $table->dropColumn(['tingkat_perkembangan', 'sifat_arsip', 'status_arsip', 'lokasi_fisik']);
        });
        Schema::table('surat_masuks', function (Blueprint $table) {
            $table->dropColumn('tembusan');
        });
        Schema::table('disposisis', function (Blueprint $table) {
            $table->dropColumn('tembusan');
        });
    }
};
