<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('splaners', function (Blueprint $table) {
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedBigInteger('file_size_asli')->nullable();
            $table->string('file_hash')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('splaners', function (Blueprint $table) {
            $table->dropColumn(['file_path', 'original_name', 'mime_type', 'file_size', 'file_size_asli', 'file_hash']);
        });
    }
};
