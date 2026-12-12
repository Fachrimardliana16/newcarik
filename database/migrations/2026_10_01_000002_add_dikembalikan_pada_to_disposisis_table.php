<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * disposisis.dikembalikan_pada was already in Disposisi::$fillable and was
 * written by the "return letter" actions in SuratMasukResource, its App panel
 * subclass and DisposisiResource — but the column was never created, so every
 * one of those actions threw "no such column: dikembalikan_pada".
 *
 * Same for disposisis.catatan: it was mass-assignable and written by the
 * return flow, while the table only ever had catatan_penyelesaian and
 * catatan_pengembalian. Those writes were redirected to catatan_pengembalian.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('disposisis') && ! Schema::hasColumn('disposisis', 'dikembalikan_pada')) {
            Schema::table('disposisis', function (Blueprint $table) {
                $table->dateTime('dikembalikan_pada')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('disposisis') && Schema::hasColumn('disposisis', 'dikembalikan_pada')) {
            Schema::table('disposisis', function (Blueprint $table) {
                $table->dropColumn('dikembalikan_pada');
            });
        }
    }
};
