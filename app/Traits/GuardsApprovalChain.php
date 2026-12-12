<?php

namespace App\Traits;

use App\Support\ApprovalChain;
use Illuminate\Database\Eloquent\Model;

/**
 * Menjaga urutan ACC bertingkat di tingkat model.
 *
 * Penjaga diletakkan di event `updating` supaya SEMUA jalur ikut terjaga —
 * aksi Filament, Livewire, tinker, impor, maupun API — bukan hanya tombol yang
 * kebetulan sedang kita ingat. Tanpa ini, siapa pun yang punya izin `update`
 * dapat menulis `status_surat_id` langsung ke tahap akhir dan melewati review
 * serta tanda tangan.
 */
trait GuardsApprovalChain
{
    public static function bootGuardsApprovalChain(): void
    {
        static::updating(function (Model $model): void {
            if (! $model->isDirty('status_surat_id')) {
                return;
            }

            // Proses tanpa pengguna (seeder, migrasi, perintah artisan, job
            // sistem) tidak punya aktor untuk dinilai, dan memang bukan jalur
            // yang bisa dipakai penyerang.
            $user = auth()->user();

            if ($user === null) {
                return;
            }

            if (! ApprovalChain::allowsTransition($model, $user, $model->status_surat_id)) {
                $from = $model->getOriginal('status_surat_id');
                $to = $model->status_surat_id;

                throw new \DomainException(
                    'Tahap naskah tidak boleh dilompati. '
                    ."Tahap sekarang: {$from}, tujuan: {$to}. "
                    .'Gunakan aksi ACC pada tahap yang berlaku.'
                );
            }
        });
    }
}
