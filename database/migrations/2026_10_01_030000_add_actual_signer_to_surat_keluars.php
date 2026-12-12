<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_keluars', function (Blueprint $table) {
            // Who actually pressed "sign". Normally the penandatangan, but a
            // delegated signer (Plh) signs with their OWN key — so verification
            // needs to know which user's public key to check against.
            $table->foreignId('actual_signer_id')->nullable()->after('penandatangan_id')->constrained('users')->nullOnDelete();

            // The Plh's name is part of the signed payload, so it has to be stored
            // or the public validation page cannot rebuild the exact bytes that
            // were signed and every delegated letter would fail verification.
            $table->string('signed_by_plh')->nullable()->after('actual_signer_id');
        });
    }

    public function down(): void
    {
        Schema::table('surat_keluars', function (Blueprint $table) {
            $table->dropForeign(['actual_signer_id']);
            $table->dropColumn(['actual_signer_id', 'signed_by_plh']);
        });
    }
};