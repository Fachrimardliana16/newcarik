<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes backing the per-user visibility scopes on the App panel lists and
 * the /download-secure authorization check.
 *
 * Every one of these queries filters on a user id and sorts on created_at;
 * without an index SQLite scans the whole table for each panel render.
 */
return new class extends Migration
{
    public function up(): void
    {
        // AppSuratMasukResource: created_by OR tujuan_user_id, ordered by created_at
        $this->addIndex('surat_masuks', ['created_by'], 'sm_created_by_idx');
        $this->addIndex('surat_masuks', ['tujuan_user_id'], 'sm_tujuan_user_idx');
        $this->addIndex('surat_masuks', ['status'], 'sm_status_idx');
        $this->addIndex('surat_masuks', ['created_at'], 'sm_created_at_idx');

        // AppSuratKeluarResource: created_by / penandatangan_id / tujuan_user_id
        $this->addIndex('surat_keluars', ['created_by'], 'sk_created_by_idx');
        $this->addIndex('surat_keluars', ['penandatangan_id'], 'sk_penandatangan_idx');
        $this->addIndex('surat_keluars', ['tujuan_user_id'], 'sk_tujuan_user_idx');
        $this->addIndex('surat_keluars', ['created_at'], 'sk_created_at_idx');

        // AppDisposisiResource: dari_user_id / kepada_user_id
        $this->addIndex('disposisis', ['dari_user_id'], 'disp_dari_user_idx');
        $this->addIndex('disposisis', ['kepada_user_id'], 'disp_kepada_user_idx');
        $this->addIndex('disposisis', ['surat_masuk_id'], 'disp_surat_masuk_idx');
        $this->addIndex('disposisis', ['surat_keluar_id'], 'disp_surat_keluar_idx');

        // FileAccessService: resolves the owning record by file_path
        $this->addIndex('surat_masuks', ['file_path'], 'sm_file_path_idx');
        $this->addIndex('surat_keluars', ['file_path'], 'sk_file_path_idx');
        $this->addIndex('notulensis', ['file_path'], 'notul_file_path_idx');

        // AppArsipDigitalResource: uploaded_by
        $this->addIndex('arsip_digitals', ['uploaded_by'], 'arsip_uploaded_by_idx');
    }

    public function down(): void
    {
        foreach ([
            'sm_created_by_idx', 'sm_tujuan_user_idx', 'sm_status_idx', 'sm_created_at_idx', 'sm_file_path_idx',
            'sk_created_by_idx', 'sk_penandatangan_idx', 'sk_tujuan_user_idx', 'sk_created_at_idx', 'sk_file_path_idx',
            'disp_dari_user_idx', 'disp_kepada_user_idx', 'disp_surat_masuk_idx', 'disp_surat_keluar_idx',
            'notul_file_path_idx', 'arsip_uploaded_by_idx',
        ] as $index) {
            $this->dropIndexAnywhere($index);
        }
    }

    private function addIndex(string $table, array $columns, string $name): void
    {
        if (! Schema::hasTable($table) || Schema::hasIndex($table, $name)) {
            return;
        }

        Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $name));
    }

    private function dropIndexAnywhere(string $name): void
    {
        foreach (Schema::getTables() as $table) {
            $tableName = is_array($table) ? ($table['name'] ?? null) : $table;
            if ($tableName && Schema::hasTable($tableName) && Schema::hasIndex($tableName, $name)) {
                Schema::table($tableName, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
            }
        }
    }
};
