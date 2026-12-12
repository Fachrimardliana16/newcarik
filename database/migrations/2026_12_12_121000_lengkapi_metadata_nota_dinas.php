<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kolom metadata berkas yang terlewat pada nota_dinas. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nota_dinas', function (Blueprint $table) {
            if (! Schema::hasColumn('nota_dinas', 'original_name')) {
                $table->string('original_name')->nullable();
            }
            if (! Schema::hasColumn('nota_dinas', 'mime_type')) {
                $table->string('mime_type', 100)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('nota_dinas', function (Blueprint $table) {
            $table->dropColumn(['original_name', 'mime_type']);
        });
    }
};
