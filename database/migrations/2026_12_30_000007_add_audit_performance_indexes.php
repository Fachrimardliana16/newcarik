<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index untuk query yang dipanggil hampir di setiap halaman panel:
 * dashboard, daftar naskah, notifikasi, verifikasi QR publik, arsip, agenda.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->addIndex('notifications', ['notifiable_type', 'notifiable_id', 'read_at'], 'notif_unread_idx');

        $this->addIndex('splaners', ['start_time'], 'splan_start_time_idx');
        $this->addIndex('splaners', ['user_id'], 'splan_user_idx');
        $this->addIndex('splaners', ['surat_masuk_id'], 'splan_surat_masuk_idx');
        $this->addIndex('splaners', ['surat_keluar_id'], 'splan_surat_keluar_idx');

        $this->addIndex('surat_masuks', ['nomor_agenda'], 'sm_nomor_agenda_idx');
        $this->addIndex('surat_masuks', ['status_surat_id'], 'sm_status_surat_idx');
        $this->addIndex('surat_masuks', ['surat_keluar_id'], 'sm_surat_keluar_idx');

        $this->addIndex('surat_keluars', ['qr_code'], 'sk_qr_idx');
        $this->addIndex('surat_keluars', ['verifikator_id'], 'sk_verifikator_idx');
        $this->addIndex('surat_keluars', ['status_surat_id'], 'sk_status_surat_idx');
        $this->addIndex('surat_keluars', ['dokumen_template_path'], 'sk_dok_template_idx');

        $this->addIndex('notulensis', ['token_hadir'], 'notul_token_idx');
        $this->addIndex('notulensis', ['qr_code'], 'notul_qr_idx');

        $this->addIndex('nota_dinas', ['tujuan_user_id'], 'nd_tujuan_idx');
        $this->addIndex('nota_dinas', ['created_by'], 'nd_created_idx');
        $this->addIndex('nota_dinas', ['qr_code'], 'nd_qr_idx');

        $this->addIndex('arsips', ['nomor_arsip'], 'arsip_nomor_idx');
        $this->addIndex('arsips', ['surat_masuk_id'], 'arsip_sm_idx');
        $this->addIndex('arsips', ['surat_keluar_id'], 'arsip_sk_idx');
        $this->addIndex('arsips', ['nota_dinas_id'], 'arsip_nd_idx');
        $this->addIndex('arsips', ['status_arsip'], 'arsip_status_idx');

        $this->addIndex('document_tembusans', ['user_id'], 'doc_tembusan_user_idx');
        $this->addIndex('arsip_peminjamans', ['arsip_id', 'status'], 'arsip_pinjam_idx');
    }

    public function down(): void
    {
        foreach ([
            'notifications' => ['notif_unread_idx'],
            'splaners' => ['splan_start_time_idx', 'splan_user_idx', 'splan_surat_masuk_idx', 'splan_surat_keluar_idx'],
            'surat_masuks' => ['sm_nomor_agenda_idx', 'sm_status_surat_idx', 'sm_surat_keluar_idx'],
            'surat_keluars' => ['sk_qr_idx', 'sk_verifikator_idx', 'sk_status_surat_idx', 'sk_dok_template_idx'],
            'notulensis' => ['notul_token_idx', 'notul_qr_idx'],
            'nota_dinas' => ['nd_tujuan_idx', 'nd_created_idx', 'nd_qr_idx'],
            'arsips' => ['arsip_nomor_idx', 'arsip_sm_idx', 'arsip_sk_idx', 'arsip_nd_idx', 'arsip_status_idx'],
            'document_tembusans' => ['doc_tembusan_user_idx'],
            'arsip_peminjamans' => ['arsip_pinjam_idx'],
        ] as $table => $names) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($names as $name) {
                if (Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $b) => $b->dropIndex($name));
                }
            }
        }
    }

    private function addIndex(string $table, array $columns, string $name): void
    {
        if (! Schema::hasTable($table) || Schema::hasIndex($table, $name)) {
            return;
        }

        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return;
            }
        }

        Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $name));
    }
};
