<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_keluars', function (Blueprint $table) {
            // Why the last approver rejected the draft. One column, overwritten on
            // each rejection: only the most recent reason matters to the creator,
            // and keeping the history would need a separate table nobody reads.
            $table->text('catatan_revisi')->nullable()->after('tembusan');
        });
    }

    public function down(): void
    {
        Schema::table('surat_keluars', function (Blueprint $table) {
            $table->dropColumn('catatan_revisi');
        });
    }
};
