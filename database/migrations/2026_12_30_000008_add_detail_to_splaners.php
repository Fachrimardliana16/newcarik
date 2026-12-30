<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('splaners', function (Blueprint $table) {
            $table->string('kategori')->nullable()->after('title');
            $table->string('prioritas')->default('Normal')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('splaners', function (Blueprint $table) {
            $table->dropColumn(['kategori', 'prioritas']);
        });
    }
};
