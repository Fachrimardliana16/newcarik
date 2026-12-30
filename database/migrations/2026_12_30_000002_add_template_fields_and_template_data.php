<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('template_surats', function (Blueprint $table) {
            $table->string('kategori')->nullable()->after('name');
            $table->text('fields')->nullable()->after('description');
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedBigInteger('file_size_asli')->nullable();
            $table->string('file_hash')->nullable();
            $table->boolean('aktif')->default(true);
        });

        Schema::table('surat_keluars', function (Blueprint $table) {
            $table->text('data_template')->nullable()->after('isi_surat');
        });
    }

    public function down(): void
    {
        Schema::table('template_surats', function (Blueprint $table) {
            $table->dropColumn([
                'kategori', 'fields', 'file_path', 'original_name', 'mime_type',
                'file_size', 'file_size_asli', 'file_hash', 'aktif',
            ]);
        });

        Schema::table('surat_keluars', function (Blueprint $table) {
            $table->dropColumn('data_template');
        });
    }
};
