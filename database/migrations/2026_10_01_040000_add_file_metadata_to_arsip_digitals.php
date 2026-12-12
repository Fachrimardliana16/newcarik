<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('arsip_digitals', function (Blueprint $table) {
            // The encrypted blob is stored under a random hash name, so without
            // these the archive cannot tell you what the file actually was: a
            // download comes back as "aBc1x2.pdf" and there is no way to confirm
            // the bytes came back intact.
            $table->string('original_name')->nullable()->after('file_path');
            $table->unsignedBigInteger('original_size')->nullable()->after('original_name');
            $table->string('mime_type')->nullable()->after('original_size');

            // gzip layer applied before encryption. Without this flag the download
            // path cannot know whether to gunzip, and would hand the user a .gz
            // file with the original document name on it.
            $table->boolean('is_compressed')->default(false)->after('mime_type');
        });
    }

    public function down(): void
    {
        Schema::table('arsip_digitals', function (Blueprint $table) {
            $table->dropColumn(['original_name', 'original_size', 'mime_type', 'is_compressed']);
        });
    }
};